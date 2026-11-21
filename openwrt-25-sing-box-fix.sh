#!/bin/sh
# sing-box-fix.sh — установка модулей nfqueue, включение службы sing-box
# Запускать от root на OpenWrt: sh sing-box-fix.sh

set -e

echo "==> 1. Определяем менеджер пакетов и ставим kmod-nft-queue"

if command -v apk >/dev/null 2>&1; then
    # OpenWrt 24.10+ / SNAPSHOT
    echo "    Обнаружен apk"
    apk update
    apk add kmod-nft-queue || echo "    [!] Не удалось установить kmod-nft-queue через apk"
elif command -v opkg >/dev/null 2>&1; then
    # Старые версии OpenWrt
    echo "    Обнаружен opkg"
    opkg update
    opkg install kmod-nft-queue || echo "    [!] Не удалось установить kmod-nft-queue через opkg"
else
    echo "    [!] Не найден ни apk, ни opkg — пропускаем установку пакета"
fi

echo "==> 2. Пробуем загрузить модули ядра вручную (на случай, если они есть, но не загружены)"
modprobe nfnetlink_queue 2>/dev/null || echo "    [!] modprobe nfnetlink_queue не удался (возможно, модуль встроен в ядро)"
modprobe nft_queue 2>/dev/null || echo "    [!] modprobe nft_queue не удался (возможно, модуль встроен в ядро)"

echo "==> 3. Включаем службу sing-box и задаём пользователя root в UCI"
uci set sing-box.main.enabled='1'
uci set sing-box.main.user='root'
uci commit sing-box
echo "    UCI обновлён: enabled=1, user=root"

echo "==> 4. Перезапускаем службу sing-box"
service sing-box restart || {
    echo "    [!] service sing-box restart вернул ошибку, пробуем stop/start"
    service sing-box stop 2>/dev/null || true
    service sing-box start
}

echo "==> 5. Ждём пару секунд и проверяем процесс"
sleep 2
if pgrep -af sing-box >/dev/null 2>&1; then
    echo "    [OK] Процесс sing-box запущен:"
    pgrep -af sing-box
else
    echo "    [!] Процесс sing-box НЕ найден. Смотрим последние логи:"
    logread | grep -i sing-box | tail -n 30
    exit 1
fi

echo "==> Готово."
