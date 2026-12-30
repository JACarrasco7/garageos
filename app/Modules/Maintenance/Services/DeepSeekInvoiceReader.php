<?php

namespace App\Modules\Maintenance\Services;

/**
 * Compatibilidad con el lector de facturas antiguo: el lector único es AiDocumentReader.
 */
class DeepSeekInvoiceReader extends AiDocumentReader implements InvoiceReaderInterface {}
