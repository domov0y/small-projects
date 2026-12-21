<?php
set_time_limit(0);
error_reporting(E_ALL);
ini_set('display_errors', '1');

// ================== CONFIG ==================
// через ваш nginx-прокси:
$SD_API_BASE = 'https://192.168.2.22/sd/sdapi/v1';
// или напрямую к бэкенду (если PHP крутится рядом с SD):
// $SD_API_BASE = 'http://192.168.2.22:7860/sdapi/v1';

$IMG_DIR = __DIR__ . '/generated';
// ============================================

// ================ HELPERS =================
function sd_get(string $url, int $timeout = 15): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,   // snakeoil — self-signed
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return [$code, $body, $err];
}

function sd_post(string $url, array $data, int $timeout = 1200): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($data, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return [$code, $body, $err];
}

if (!is_dir($IMG_DIR)) {
    @mkdir($IMG_DIR, 0755, true);
}

// ================ РАЗДАЧА КАРТИНОК ================
// ?img=filename[&download=1]  — отдаём файл из generated/ только через PHP
if (isset($_GET['img'])) {
    $f = basename($_GET['img']);
    $p = $IMG_DIR . '/' . $f;
    if (!is_file($p)) {
        http_response_code(404);
        exit('not found');
    }
    header('Content-Type: image/png');
    header('Content-Length: ' . filesize($p));
    if (isset($_GET['download'])) {
        header('Content-Disposition: attachment; filename="' . $f . '"');
    }
    readfile($p);
    exit;
}

// ================ ДАННЫЕ ДЛЯ ФОРМЫ ================
$errors  = [];
$results = [];
$seedUsed = null;

[$c1, $r1, $e1] = sd_get($SD_API_BASE . '/sd-models');
$models = [];
if ($c1 === 200) {
    $arr = json_decode($r1, true);
    if (is_array($arr)) {
        foreach ($arr as $m) {
            $models[] = $m['title'] ?? $m['model_name'] ?? '';
        }
    }
} else {
    $errors[] = "sd-models: HTTP $c1 " . ($e1 ?: '');
}

[$c2, $r2] = sd_get($SD_API_BASE . '/samplers');
$samplers = ['Euler', 'Euler a', 'DPM++ 2M Karras', 'DPM++ SDE Karras'];
if ($c2 === 200) {
    $arr = json_decode($r2, true);
    if (is_array($arr)) {
        $tmp = array_values(array_filter(array_column($arr, 'name')));
        if ($tmp) $samplers = $tmp;
    }
}

[$c3, $r3] = sd_get($SD_API_BASE . '/options');
$current_model = '';
if ($c3 === 200) {
    $opts = json_decode($r3, true);
    $current_model = $opts['sd_model_checkpoint'] ?? '';
}

// ================ ГЕНЕРАЦИЯ ================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['prompt'])) {
    $payload = [
        'prompt'          => (string)$_POST['prompt'],
        'negative_prompt' => (string)($_POST['negative_prompt'] ?? ''),
        'steps'           => max(1, (int)($_POST['steps'] ?? 20)),
        'width'           => max(64, min(2048, (int)($_POST['width'] ?? 512))),
        'height'          => max(64, min(2048, (int)($_POST['height'] ?? 512))),
        'cfg_scale'       => (float)($_POST['cfg_scale'] ?? 7),
        'sampler_name'    => (string)($_POST['sampler_name'] ?? 'Euler'),
        'seed'            => (int)($_POST['seed'] ?? -1),
    ];

    $want = (string)($_POST['model'] ?? '');
    if ($want !== '' && $want !== $current_model) {
        // переключение чекпоинта на один запрос
        $payload['override_settings'] = ['sd_model_checkpoint' => $want];
        $payload['override_settings_restore_afterwards'] = false;
    }

    [$code, $body, $err] = sd_post($SD_API_BASE . '/txt2img', $payload);
    if ($code !== 200) {
        $errors[] = "txt2img: HTTP $code " . ($err ?: substr((string)$body, 0, 400));
    } else {
        $j = json_decode($body, true);
        if (!is_array($j) || empty($j['images'])) {
            $errors[] = 'txt2img: пустой/неожиданный ответ API';
        } else {
            foreach ($j['images'] as $i => $b64) {
                $bin = base64_decode($b64, true);
                if ($bin === false) continue;
                $fname = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . "_{$i}.png";
                file_put_contents($IMG_DIR . '/' . $fname, $bin);
                $results[] = $fname;
            }
            if (!empty($j['info'])) {
                $inf = json_decode($j['info'], true);
                if (is_array($inf)) {
                    $seedUsed = $inf['seed'] ?? $inf['Seed'] ?? null;
                }
            }
            if (!$results) $errors[] = 'не удалось декодировать изображение';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SD Web UI — прокси</title>
<style>
  :root { color-scheme: dark; }
  * { box-sizing: border-box; }
  body { font-family: system-ui, sans-serif; background:#111; color:#e5e5e5;
         margin:0; padding:24px; }
  h1 { font-size:20px; margin:0 0 16px; }
  .wrap { max-width:1100px; margin:0 auto; display:grid; gap:24px;
          grid-template-columns: 380px 1fr; }
  @media (max-width:900px) { .wrap { grid-template-columns: 1fr; } }
  .card { background:#1a1a1a; border:1px solid #2a2a2a; border-radius:12px; padding:16px; }
  label { display:block; font-size:13px; color:#aaa; margin:12px 0 4px; }
  textarea, input[type=number], select, input[type=text] {
    width:100%; background:#0f0f0f; color:#e5e5e5;
    border:1px solid #333; border-radius:8px; padding:8px 10px; font:inherit;
  }
  textarea { resize:vertical; min-height:70px; }
  .row { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
  button { margin-top:16px; width:100%; padding:10px 16px; font:inherit;
           background:#3b82f6; color:#fff; border:0; border-radius:8px; cursor:pointer; }
  button:disabled { opacity:.6; cursor:wait; }
  .status { font-size:13px; padding:8px 12px; border-radius:8px; margin-bottom:12px; }
  .status.ok  { background:#14532d; color:#86efac; }
  .status.err { background:#450a0a; color:#fca5a5; }
  .img-grid { display:grid; gap:12px;
              grid-template-columns:repeat(auto-fill, minmax(240px,1fr)); }
  .img-grid figure { margin:0; background:#0f0f0f; border:1px solid #2a2a2a;
                     border-radius:10px; overflow:hidden; }
  .img-grid img { display:block; width:100%; height:auto; }
  .img-grid figcaption { padding:8px 10px; font-size:12px; color:#888;
                         display:flex; justify-content:space-between; }
  .img-grid a { color:#60a5fa; text-decoration:none; }
  .meta { font-size:12px; color:#888; margin-top:8px; word-break:break-all; }
  .hint { font-size:12px; color:#666; margin-top:8px; }
</style>
</head>
<body>
<div class="wrap">

  <form method="post" class="card">
    <h1>SD generate</h1>

    <?php if ($c1 === 200): ?>
      <div class="status ok">SD API доступен · моделей: <?= count($models) ?></div>
    <?php else: ?>
      <div class="status err">SD API недоступен (HTTP <?= (int)$c1 ?>)</div>
    <?php endif; ?>

    <?php foreach ($errors as $e): ?>
      <div class="status err"><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <label>Модель</label>
    <select name="model">
      <?php if (!$models): ?>
        <option value="">— нет данных —</option>
      <?php else: foreach ($models as $m): ?>
        <option value="<?= htmlspecialchars($m) ?>"
          <?= $m === $current_model ? 'selected' : '' ?>>
          <?= htmlspecialchars($m) ?>
        </option>
      <?php endforeach; endif; ?>
    </select>

    <label>Prompt</label>
    <textarea name="prompt" required><?= htmlspecialchars($_POST['prompt']
      ?? 'a cat sitting on a windowsill, soft evening light, cinematic') ?></textarea>

    <label>Negative prompt</label>
    <textarea name="negative_prompt"><?= htmlspecialchars($_POST['negative_prompt']
      ?? 'blurry, low quality, watermark, deformed') ?></textarea>

    <div class="row">
      <div>
        <label>Ширина</label>
        <input type="number" name="width" min="64" max="2048" step="8"
               value="<?= (int)($_POST['width'] ?? 512) ?>">
      </div>
      <div>
        <label>Высота</label>
        <input type="number" name="height" min="64" max="2048" step="8"
               value="<?= (int)($_POST['height'] ?? 512) ?>">
      </div>
    </div>

    <div class="row">
      <div>
        <label>Steps</label>
        <input type="number" name="steps" min="1" max="150"
               value="<?= (int)($_POST['steps'] ?? 20) ?>">
      </div>
      <div>
        <label>CFG</label>
        <input type="number" name="cfg_scale" min="1" max="30" step="0.5"
               value="<?= htmlspecialchars($_POST['cfg_scale'] ?? '7') ?>">
      </div>
    </div>

    <label>Sampler</label>
    <select name="sampler_name">
      <?php foreach ($samplers as $s): ?>
        <option value="<?= htmlspecialchars($s) ?>"
          <?= ($_POST['sampler_name'] ?? 'Euler') === $s ? 'selected' : '' ?>>
          <?= htmlspecialchars($s) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>Seed (-1 = случайный)</label>
    <input type="number" name="seed" value="<?= (int)($_POST['seed'] ?? -1) ?>">

    <button type="submit">Сгенерировать</button>

    <p class="hint">API: <?= htmlspecialchars($SD_API_BASE) ?></p>
  </form>

  <div class="card">
    <h1>Результат</h1>
    <?php if (!$results): ?>
      <p class="hint">Здесь появятся сгенерированные изображения.</p>
    <?php else: ?>
      <div class="img-grid">
        <?php foreach ($results as $f): ?>
          <figure>
            <img src="?img=<?= urlencode($f) ?>" alt="result">
            <figcaption>
              <span><?= htmlspecialchars($f) ?></span>
              <a href="?img=<?= urlencode($f) ?>&download=1">скачать</a>
            </figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
      <?php if ($seedUsed !== null): ?>
        <div class="meta">seed: <?= htmlspecialchars((string)$seedUsed) ?></div>
      <?php endif; ?>
    <?php endif; ?>
  </div>

</div>
</body>
</html>