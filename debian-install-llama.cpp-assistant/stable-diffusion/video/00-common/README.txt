Видео-рецепты для sd-server (stable-diffusion.cpp).

Стиль как в соседних .txt: примитивные wget + start.

Общая схема:
1) собрать sd-server (см. ../stable-diffusion-install.txt)
2) mkdir -p ~/models/{diffusion_models,vae,text_encoders,clip_vision,audio_encoders,lora,upscalers} ~/output
3) в папке модели: download-models.txt
4) start-sd-server.txt — запуск сервера с нужными весами
5) Web UI: http://IP:7860/  (или как в start)
6) API: POST /sdcpp/v1/vid_gen

Рецепты (id в Web UI / model.recipe):
  wan21-t2v, wan21-i2v, wan21-flf2v, wan21-vace
  wan22-t2v, wan22-i2v, wan22-s2v, wan22-ti2v-5b
  ltx23-dev, ltx23-distilled, ltx25-dev
  hunyuan-video-15-t2v, hunyuan-video-15-i2v
  minimax-h3-fl2va, minimax-h3-ref2va
  lingbot-video-dense, lingbot-video-moe

Frame alignment (важно):
  Wan / Hunyuan / LingBot: 4n+1  (33, 49, 81 ...)
  LTX: 8n+1
  MiniMax-H3: 17n+5, min 5, обычно 24 fps

sd-server можно стартовать без модели и выбирать recipe + файлы в UI,
или сразу указать --diffusion-model / --vae / ... как в твоём start-stable-diffusion.txt.
