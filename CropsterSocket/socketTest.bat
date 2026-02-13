@echo off
set TASKNAME=phpCropsterSocket.exe
SETLOCAL ENABLEDELAYEDEXPANSION


set TASKTOTAL=0
for /F "tokens=1-2" %%A in ('tasklist.exe /nh /fi "imagename eq %TASKNAME%"') do (
  set /A TASKTOTAL=!TASKTOTAL!+1
	echo %%A %%B
	if %%A==%TASKNAME%  goto :eof
)

echo starting server %TASKNAME%

REM SCHTASKS /Run /TN "socketStart"

net stop CropsterSocket
net start CropsterSocket
