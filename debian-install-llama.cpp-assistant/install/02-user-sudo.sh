#!/bin/bash

read -p "Имя пользователя: " username
usermod -aG sudo "$username"
