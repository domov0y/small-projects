Картинки для sd-server (stable-diffusion.cpp).

Стиль как в video/ и в корневых .txt: download-models.txt + start-sd-server.txt.

Общие папки models/ — см. video/00-common/mkdir-models.txt
  (добавь checkpoints/ если ещё нет):
  mkdir -p ~/models/checkpoints

Рецепты (основные):
  sd1-checkpoint, sdxl-checkpoint
  sd35-medium, sd35-large
  flux1-dev, flux1-schnell
  qwen-image, qwen-image-21, qwen-image-21-turbo
  z-image, z-image-turbo
  chroma

Запуск:
  Web UI http://IP:7860/  -> Recipe -> Load models -> Generate
  или API POST /sdcpp/v1/img_gen

Примечание: твой текущий start-stable-diffusion.txt = Qwen Image 2.1
  (см. image/qwen-image-21/).
