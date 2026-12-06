#!/bin/bash

mkdir -p ~/tmp
export TMPDIR=~/tmp

wget https://developer.download.nvidia.com/compute/cuda/13.0.0/local_installers/cuda_13.0.0_580.65.06_linux.run

sh cuda_13.0.0_580.65.06_linux.run --silent --toolkit

export TMPDIR=/tmp
