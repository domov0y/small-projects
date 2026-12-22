#!/bin/bash
git clone https://github.com/ggml-org/whisper.cpp
cd whisper.cpp

cmake -B build
cmake --build build -j --config Release

sudo cmake --install build
sudo ldconfig
