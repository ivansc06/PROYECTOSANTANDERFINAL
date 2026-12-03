@echo off
setlocal
set "FERIA_PHP=C:\xampp\php\php.exe"
if not exist "%FERIA_PHP%" set "FERIA_PHP=C:\DAM\XAMPP\php\php.exe"
if not exist "%FERIA_PHP%" (
    echo No se encontro PHP en %FERIA_PHP%.
    echo Instala XAMPP o ajusta la ruta en este archivo.
    pause
    exit /b 1
)
set "FERIA_SESIONES=%TEMP%\BusinessMatch-sessions"
if not exist "%FERIA_SESIONES%\." mkdir "%FERIA_SESIONES%"
if not exist "%FERIA_SESIONES%\." (
    echo No se pudo crear la carpeta de sesiones.
    pause
    exit /b 1
)
echo Abre http://127.0.0.1:8088 en el navegador.
echo Para detener el servidor, pulsa Ctrl+C.
"%FERIA_PHP%" -d "session.save_path=\"%FERIA_SESIONES%\"" -S 127.0.0.1:8088 -t "%~dp0web"
if errorlevel 1 pause
