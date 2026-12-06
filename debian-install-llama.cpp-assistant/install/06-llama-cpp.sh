#!/bin/bash

# Сборка и установка llama.cpp будет добавлена отдельно.
git clone https://github.com/ggml-org/llama.cpp.git

cd llama.cpp
rm -rf build
mkdir build
cmake -B build -DGGML_CUDA=ON -DCMAKE_CUDA_COMPILER=/usr/local/cuda/bin/nvcc -DCMAKE_CUDA_ARCHITECTURES=75 -DLLAMA_BUILD_UI=ON -DLLAMA_USE_PREBUILT_UI=ON
cmake --build build --config Release -j 40
cmake --install build
ldconfig
