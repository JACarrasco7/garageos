' Comprueba si el bus tiene trabajo y, solo entonces, arranca el vigilante sin ventana.
' Lo llama la tarea programada del proyecto (scripts\bus-instalar.bat). Rastro en _tmp\bus\tarea.log.
Set fso = CreateObject("Scripting.FileSystemObject")
raiz = fso.GetParentFolderName(fso.GetParentFolderName(WScript.ScriptFullName))
If Not fso.FolderExists(raiz & "\_tmp") Then fso.CreateFolder(raiz & "\_tmp")
If Not fso.FolderExists(raiz & "\_tmp\bus") Then fso.CreateFolder(raiz & "\_tmp\bus")
Set sh = CreateObject("WScript.Shell")
sh.CurrentDirectory = raiz
sh.Run "cmd /c node scripts\bus-ciclo.cjs asegurar --si-hay-trabajo >> _tmp\bus\tarea.log 2>&1", 0, False
' Avisos al movil: solo en proyectos Laravel que tengan el comando bus:avisar.
If fso.FileExists(raiz & "\app\Console\Commands\BusAvisar.php") Then sh.Run "cmd /c node scripts\bus-vigilancia.cjs >> _tmp\bus\tarea.log 2>&1", 0, True
