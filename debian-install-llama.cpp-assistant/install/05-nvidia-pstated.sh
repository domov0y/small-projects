#!/bin/bash

git clone https://github.com/sasha0552/nvidia-pstated.git
cd nvidia-pstated

cmake -B build
cmake --build build

install -m 755 build/nvidia-pstated /usr/local/bin/nvidia-pstated
install -m 644 ../systemd/nvidia-pstated.service /etc/systemd/system/nvidia-pstated.service

systemctl daemon-reload
systemctl start nvidia-pstated
systemctl enable nvidia-pstated
