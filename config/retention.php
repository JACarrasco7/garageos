<?php

return [
    // Días que se guardan los registros de seguridad y actividad.
    'security_logs_days' => (int) env('RETENTION_SECURITY_LOGS_DAYS', 30),
    // Margen tras caducar una invitación o un traspaso antes de borrarla.
    'expired_invitations_days' => (int) env('RETENTION_EXPIRED_INVITATIONS_DAYS', 7),
    // Las copias personales se descargan en 24 h; se borran al día siguiente.
    'exports_days' => (int) env('RETENTION_EXPORTS_DAYS', 1),
    // Fotos de facturas escaneadas con IA que no se llegaron a guardar y temporales.
    'ai_readings_days' => (int) env('RETENTION_AI_READINGS_DAYS', 7),
    'temp_files_days' => (int) env('RETENTION_TEMP_FILES_DAYS', 1),
    // Conversaciones con el asistente.
    'ai_chat_days' => (int) env('RETENTION_AI_CHAT_DAYS', 90),
];
