<?php

require_once __DIR__ . '/db.php';

/**
 * Retorna a chave PIX configurada para esta instância.
 * Retorna string vazia se não configurada.
 */
function pix_chave_instancia(): string
{
    try {
        $stmt = db()->prepare(
            "SELECT valor FROM configuracoes WHERE chave = 'pix_chave' LIMIT 1"
        );
        $stmt->execute();
        return (string) ($stmt->fetchColumn() ?? '');
    } catch (PDOException) {
        return '';
    }
}

/**
 * Converte caracteres acentuados para ASCII puro.
 *
 * O spec EMV BR Code exige que os campos de texto (Merchant Name,
 * Merchant City, Additional Data) contenham apenas caracteres ASCII
 * imprimíveis (0x20–0x7E). Usar UTF-8 nestes campos provoca
 * divergência entre o CRC16 calculado pelo PHP e os bytes que o
 * qrcodejs grava no QR, tornando o código ilegível pelos apps de banco.
 *
 * @internal
 */
function _pix_ascii(string $str): string
{
    $de   = [
        'À','Á','Â','Ã','Ä','Å','à','á','â','ã','ä','å',
        'È','É','Ê','Ë','è','é','ê','ë',
        'Ì','Í','Î','Ï','ì','í','î','ï',
        'Ò','Ó','Ô','Õ','Ö','ò','ó','ô','õ','ö',
        'Ù','Ú','Û','Ü','ù','ú','û','ü',
        'Ç','ç','Ñ','ñ','Ý','ý','ÿ',
    ];
    $para = [
        'A','A','A','A','A','A','a','a','a','a','a','a',
        'E','E','E','E','e','e','e','e',
        'I','I','I','I','i','i','i','i',
        'O','O','O','O','O','o','o','o','o','o',
        'U','U','U','U','u','u','u','u',
        'C','c','N','n','Y','y','y',
    ];
    return str_replace($de, $para, $str);
}

/**
 * Gera o payload EMV BR Code (PIX estático com valor).
 * Segue a especificação do Banco Central do Brasil.
 *
 * @param string $chave     Chave PIX do recebedor
 * @param float  $valor     Valor da transação
 * @param string $nome      Nome do recebedor (máx. 25 caracteres)
 * @param string $cidade    Cidade do recebedor (máx. 15 caracteres, sem acentos)
 * @param string $descricao Texto exibido no app do banco (máx. 36 caracteres)
 */
function pix_gerar_payload(
    string $chave,
    float  $valor,
    string $nome,
    string $cidade,
    string $descricao = ''
): string {
    // Normaliza para ASCII e aplica limites da spec EMV BR Code
    $chave     = mb_substr(trim($chave),              0, 77, 'UTF-8'); // chave: preserva original (e-mail, UUID)
    $nome      = mb_substr(_pix_ascii(trim($nome)),   0, 25, 'UTF-8'); // field 59: ASCII obrigatório
    $cidade    = mb_substr(_pix_ascii(trim($cidade)), 0, 15, 'UTF-8'); // field 60: ASCII obrigatório
    $descricao = mb_substr(_pix_ascii(trim($descricao)), 0, 36, 'UTF-8'); // field 62.02: ASCII obrigatório

    // Helper: monta campo EMV no formato ID + tamanho (2 dígitos) + valor
    $campo = static function (string $id, string $val): string {
        return $id . str_pad(strlen($val), 2, '0', STR_PAD_LEFT) . $val;
    };

    // Campo 26 — Merchant Account Information
    // GUI deve ser minúsculo conforme Manual BR Code do BCB (May 2020)
    $gui  = $campo('00', 'br.gov.bcb.pix');
    $key  = $campo('01', $chave);
    $desc = $descricao !== '' ? $campo('02', $descricao) : '';
    $mai  = $campo('26', $gui . $key . $desc);

    // Campo 62 — Additional Data Field (txid = *** para QR estático)
    $adf = $campo('62', $campo('05', '***'));

    $valor_fmt = number_format($valor, 2, '.', '');

    $payload =
        $campo('00', '01')       . // Payload Format Indicator
        $mai                     . // Merchant Account Information
        $campo('52', '0000')     . // Merchant Category Code
        $campo('53', '986')      . // Transaction Currency (BRL)
        $campo('54', $valor_fmt) . // Transaction Amount
        $campo('58', 'BR')       . // Country Code
        $campo('59', $nome)      . // Merchant Name
        $campo('60', $cidade)    . // Merchant City
        $adf                     . // Additional Data
        '6304';                    // CRC16 placeholder

    return $payload . _pix_crc16($payload);
}

/**
 * Calcula CRC16/CCITT-FALSE conforme especificação EMV.
 * @internal
 */
function _pix_crc16(string $str): string
{
    $crc = 0xFFFF;
    for ($i = 0, $len = strlen($str); $i < $len; $i++) {
        $crc ^= ord($str[$i]) << 8;
        for ($j = 0; $j < 8; $j++) {
            $crc = ($crc & 0x8000)
                ? (($crc << 1) ^ 0x1021) & 0xFFFF
                : ($crc << 1) & 0xFFFF;
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}
