# debian13-install-llama-assistant

Небольшой набор простых скриптов для подготовки Debian 13 под сервер инференса
с несколькими NVIDIA CMP 50HX.

Запускать системные установщики от `root`.

## Состав

- `install/01-base.sh` — обновление Debian и базовый набор пакетов.
- `install/02-user-sudo.sh` — добавить существующего пользователя в группу `sudo`.
- `install/03-nvidia-driver.sh` — пустая заготовка; установку драйвера добавим отдельно.
- `install/04-cuda.sh` — установить CUDA Toolkit 13.0.0 без драйвера.
- `install/05-nvidia-pstated.sh` — скачать и собрать nvidia-pstated, установить бинарник и локальный systemd unit.
- `install/06-llama-cpp.sh` — пустая заготовка; сборку llama.cpp добавим отдельно.
- `systemd/nvidia-pstated.service` — локальный unit-файл проекта. Редактируйте его под свою конфигурацию.

## Установка
