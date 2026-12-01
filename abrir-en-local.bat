@echo off
set "FERIA_PHP=C:\xampp\php\php.exe"
if not exist "%FERIA_PHP%" (
    echo No se encontro PHP en %FERIA_PHP%.
    echo Instala XAMPP o ajusta la ruta en este archivo.
    pause
    exit /b 1
)
echo Abre http://127.0.0.1:8080 en el navegador.
echo Para detener el servidor, pulsa Ctrl+C.
"%FERIA_PHP%" -S 127.0.0.1:8080 -t "%~dp0web"
if errorlevel 1 pause
