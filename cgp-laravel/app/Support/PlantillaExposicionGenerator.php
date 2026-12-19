<?php

namespace App\Support;

/**
 * Genera plantillas formales y editables de la "Carta de Exposición de Motivos"
 * en formatos abiertos y estándar:
 *  - Word (.docx / OOXML)
 *  - LibreOffice (.odt / OpenDocument Text)
 *
 * Ambas incluyen encabezado y pie de página editables (para que Persona Natural,
 * Comuna, Consejo Comunal o Ente puedan personalizarlos libremente) y líneas
 * formales para Firma autógrafa y Huella dactilar.
 */
final class PlantillaExposicionGenerator
{
    /**
     * Genera el contenido binario de una plantilla .docx válida.
     *
     * @param  array<string, string>  $datos
     */
    public static function generarDocx(array $datos = []): string
    {
        $d = self::normalizarDatos($datos);
        $x = fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $contentTypes = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
  <Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>
  <Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>
</Types>
XML;

        $rootRels = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML;

        $docRels = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>
</Relationships>
XML;

        $styles = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:docDefaults>
    <w:rPrDefault>
      <w:rPr>
        <w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/>
        <w:sz w:val="22"/>
        <w:szCs w:val="22"/>
        <w:lang w:val="es-VE"/>
      </w:rPr>
    </w:rPrDefault>
  </w:docDefaults>
  <w:style w:type="paragraph" w:default="1" w:styleId="Normal">
    <w:name w:val="Normal"/>
    <w:pPr><w:spacing w:after="120" w:line="276" w:lineRule="auto"/></w:pPr>
  </w:style>
</w:styles>
XML;

        $header = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:hdr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:p>
    <w:pPr>
      <w:jc w:val="center"/>
      <w:pBdr><w:bottom w:val="single" w:sz="6" w:space="4" w:color="1565C0"/></w:pBdr>
      <w:spacing w:after="80"/>
    </w:pPr>
    <w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="0F2340"/></w:rPr><w:t>REPÚBLICA BOLIVARIANA DE VENEZUELA</w:t></w:r>
  </w:p>
  <w:p>
    <w:pPr><w:jc w:val="center"/><w:spacing w:after="40"/></w:pPr>
    <w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="0F2340"/></w:rPr><w:t>ESTADO PORTUGUESA · MUNICIPIO PÁEZ</w:t></w:r>
  </w:p>
  <w:p>
    <w:pPr><w:jc w:val="center"/><w:spacing w:after="60"/></w:pPr>
    <w:r><w:rPr><w:i/><w:sz w:val="16"/><w:color w:val="64748B"/></w:rPr><w:t>[ENCABEZADO EDITABLE: Si representa una Comuna, Consejo Comunal, Órgano o Ente, sustituya este texto por su membrete oficial. Eliminar si no aplica lo antes mencinado]</w:t></w:r>
  </w:p>
</w:hdr>
XML;

        $footer = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:p>
    <w:pPr>
      <w:jc w:val="center"/>
      <w:pBdr><w:top w:val="single" w:sz="4" w:space="4" w:color="CBD5E1"/></w:pBdr>
      <w:spacing w:before="60" w:after="20"/>
    </w:pPr>
    <w:r><w:rPr><w:sz w:val="16"/><w:color w:val="64748B"/></w:rPr><w:t xml:space="preserve">[PIE DE PÁGINA EDITABLE] Dirección: {$x($d['direccion'])} · Teléfono: {$x($d['telefono'])} · Correo: {$x($d['correo'])}</w:t></w:r>
  </w:p>
  <w:p>
    <w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr>
    <w:r><w:rPr><w:i/><w:sz w:val="14"/><w:color w:val="94A3B8"/></w:rPr><w:t>(Puede personalizar este pie de página con los datos de contacto de su persona, comuna o institución)</w:t></w:r>
  </w:p>
</w:ftr>
XML;

        // Dividir la narración en párrafos OOXML respetando saltos de línea.
        $lineasNarracion = preg_split('/\r\n|\r|\n/', $d['narracion']) ?: [''];
        $xmlNarracion = '';
        foreach ($lineasNarracion as $linea) {
            $textoLinea = trim($linea);
            if ($textoLinea === '') {
                $xmlNarracion .= '<w:p><w:pPr><w:spacing w:after="100"/></w:pPr></w:p>';
                continue;
            }
            $xmlNarracion .= '<w:p>'
                .'<w:pPr><w:jc w:val="both"/><w:spacing w:after="120" w:line="276" w:lineRule="auto"/></w:pPr>'
                .'<w:r><w:rPr><w:sz w:val="22"/></w:rPr><w:t xml:space="preserve">'.$x($textoLinea).'</w:t></w:r>'
                .'</w:p>';
        }

        $xmlExpediente = $d['expediente'] !== ''
            ? '<w:p><w:pPr><w:jc w:val="right"/><w:spacing w:after="80"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="1565C0"/></w:rPr><w:t>Expediente N°: '.$x($d['expediente']).'</w:t></w:r></w:p>'
            : '';

        $document = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"
            xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <w:body>
    <w:p>
      <w:pPr><w:jc w:val="right"/><w:spacing w:after="180"/></w:pPr>
      <w:r><w:rPr><w:sz w:val="22"/></w:rPr><w:t>Acarigua, {$x($d['fecha_texto'])}</w:t></w:r>
    </w:p>
    {$xmlExpediente}
    <w:p><w:pPr><w:spacing w:after="20"/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>Ciudadano(a):</w:t></w:r></w:p>
    <w:p><w:pPr><w:spacing w:after="20"/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>Contralor(a) del Municipio Páez</w:t></w:r></w:p>
    <w:p><w:pPr><w:spacing w:after="20"/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>Dirección de Atención al Ciudadano (DAC)</w:t></w:r></w:p>
    <w:p><w:pPr><w:spacing w:after="220"/></w:pPr><w:r><w:rPr><w:i/><w:color w:val="475569"/></w:rPr><w:t>Su Despacho. —</w:t></w:r></w:p>

    <w:p>
      <w:pPr>
        <w:jc w:val="center"/>
        <w:spacing w:before="60" w:after="220"/>
        <w:pBdr><w:bottom w:val="single" w:sz="6" w:space="4" w:color="0F2340"/></w:pBdr>
      </w:pPr>
      <w:r><w:rPr><w:b/><w:sz w:val="24"/><w:color w:val="0F2340"/></w:rPr><w:t>CARTA DE EXPOSICIÓN DE MOTIVOS</w:t></w:r>
    </w:p>

    <w:p>
      <w:pPr><w:jc w:val="both"/><w:spacing w:after="140" w:line="276" w:lineRule="auto"/></w:pPr>
      <w:r><w:t xml:space="preserve">Quien suscribe, </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>{$x($d['nombre'])}</w:t></w:r>
      <w:r><w:t xml:space="preserve">, mayor de edad, titular de la Cédula de Identidad / Pasaporte N° </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>{$x($d['cedula'])}</w:t></w:r>
      <w:r><w:t xml:space="preserve">, domiciliado(a) en </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>{$x($d['direccion'])}</w:t></w:r>
      <w:r><w:t xml:space="preserve">, correo electrónico </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>{$x($d['correo'])}</w:t></w:r>
      <w:r><w:t xml:space="preserve">, teléfono de contacto </w:t></w:r>
      <w:r><w:rPr><w:b/></w:rPr><w:t>{$x($d['telefono'])}</w:t></w:r>
      <w:r><w:t xml:space="preserve">, ante usted acudo respetuosamente con el objeto de exponer de manera amplia, detallada y circunstanciada los hechos que fundamentan el presente trámite:</w:t></w:r>
    </w:p>

    <w:p>
      <w:pPr><w:spacing w:before="80" w:after="100"/></w:pPr>
      <w:r><w:rPr><w:b/><w:color w:val="1565C0"/></w:rPr><w:t>DESCRIPCIÓN DETALLADA DE LOS HECHOS:</w:t></w:r>
    </w:p>

    {$xmlNarracion}

    <w:p>
      <w:pPr><w:jc w:val="both"/><w:spacing w:before="140" w:after="120" w:line="276" w:lineRule="auto"/></w:pPr>
      <w:r><w:t>Declaro bajo juramento que los hechos y datos aquí expuestos son fidedignos y que cualquier falsedad involucra las sanciones previstas en la ley. Consigno la presente Carta de Exposición de Motivos debidamente firmada y con mi huella dactilar ante la Dirección de Atención al Ciudadano de la Contraloría del Municipio Páez, dentro del lapso de cinco (5) días hábiles improrrogables correspondiente a la fase "En tramitación", para los fines legales consiguientes.</w:t></w:r>
    </w:p>

    <w:p><w:pPr><w:spacing w:after="360"/></w:pPr><w:r><w:t>Atentamente,</w:t></w:r></w:p>

    <w:tbl>
      <w:tblPr>
        <w:tblW w:w="9360" w:type="dxa"/>
        <w:tblBorders>
          <w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/>
          <w:insideH w:val="none"/><w:insideV w:val="none"/>
        </w:tblBorders>
      </w:tblPr>
      <w:tblGrid>
        <w:gridCol w:w="5200"/>
        <w:gridCol w:w="4160"/>
      </w:tblGrid>
      <w:tr>
        <w:tc>
          <w:tcPr><w:tcW w:w="5200" w:type="dxa"/><w:vAlign w:val="bottom"/></w:tcPr>
          <w:p><w:pPr><w:spacing w:before="520" w:after="60"/></w:pPr></w:p>
          <w:p>
            <w:pPr><w:jc w:val="center"/><w:pBdr><w:top w:val="single" w:sz="8" w:space="4" w:color="0F2340"/></w:pBdr><w:ind w:left="240" w:right="240"/><w:spacing w:after="40"/></w:pPr>
            <w:r><w:rPr><w:b/><w:sz w:val="20"/></w:rPr><w:t>FIRMA DEL DENUNCIANTE / SOLICITANTE</w:t></w:r>
          </w:p>
          <w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="20"/></w:pPr><w:r><w:rPr><w:sz w:val="18"/></w:rPr><w:t>Nombres y Apellidos: {$x($d['nombre'])}</w:t></w:r></w:p>
          <w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="20"/></w:pPr><w:r><w:rPr><w:sz w:val="18"/></w:rPr><w:t>C.I. / Pasaporte: {$x($d['cedula'])}</w:t></w:r></w:p>
          <w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr><w:r><w:rPr><w:sz w:val="18"/></w:rPr><w:t>Teléfono: {$x($d['telefono'])}</w:t></w:r></w:p>
        </w:tc>
        <w:tc>
          <w:tcPr><w:tcW w:w="4160" w:type="dxa"/><w:vAlign w:val="bottom"/></w:tcPr>
          <w:p><w:pPr><w:spacing w:before="520" w:after="60"/></w:pPr></w:p>
          <w:p>
            <w:pPr><w:jc w:val="center"/><w:pBdr><w:top w:val="single" w:sz="8" w:space="4" w:color="0F2340"/></w:pBdr><w:ind w:left="480" w:right="480"/><w:spacing w:after="40"/></w:pPr>
            <w:r><w:rPr><w:b/><w:sz w:val="20"/></w:rPr><w:t>HUELLA DACTILAR</w:t></w:r>
          </w:p>
          <w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="20"/></w:pPr><w:r><w:rPr><w:i/><w:sz w:val="18"/><w:color w:val="475569"/></w:rPr><w:t>(Estampar pulgar derecho)</w:t></w:r></w:p>
          <w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr><w:r><w:rPr><w:sz w:val="16"/><w:color w:val="94A3B8"/></w:rPr><w:t> </w:t></w:r></w:p>
        </w:tc>
      </w:tr>
    </w:tbl>

    <w:sectPr>
      <w:headerReference w:type="default" r:id="rId2"/>
      <w:footerReference w:type="default" r:id="rId3"/>
      <w:pgSz w:w="12240" w:h="15840"/>
      <w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="560" w:footer="560" w:gutter="0"/>
    </w:sectPr>
  </w:body>
</w:document>
XML;

        return self::empaquetarZip([
            '[Content_Types].xml' => $contentTypes,
            '_rels/.rels' => $rootRels,
            'word/_rels/document.xml.rels' => $docRels,
            'word/styles.xml' => $styles,
            'word/header1.xml' => $header,
            'word/footer1.xml' => $footer,
            'word/document.xml' => $document,
        ]);
    }

    /**
     * Genera el contenido binario de una plantilla .odt (LibreOffice Writer / ODF) válida.
     *
     * @param  array<string, string>  $datos
     */
    public static function generarOdt(array $datos = []): string
    {
        $d = self::normalizarDatos($datos);
        $x = fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $mimetype = 'application/vnd.oasis.opendocument.text';

        $manifest = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<manifest:manifest xmlns:manifest="urn:oasis:names:tc:opendocument:xmlns:manifest:1.0" manifest:version="1.2">
  <manifest:file-entry manifest:full-path="/" manifest:media-type="application/vnd.oasis.opendocument.text"/>
  <manifest:file-entry manifest:full-path="content.xml" manifest:media-type="text/xml"/>
  <manifest:file-entry manifest:full-path="styles.xml" manifest:media-type="text/xml"/>
  <manifest:file-entry manifest:full-path="meta.xml" manifest:media-type="text/xml"/>
</manifest:manifest>
XML;

        $meta = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<office:document-meta xmlns:office="urn:oasis:names:tc:opendocument:xmlns:office:1.0"
                      xmlns:dc="http://purl.org/dc/elements/1.1/"
                      office:version="1.2">
  <office:meta>
    <dc:title>Carta de Exposición de Motivos - Contraloría del Municipio Páez</dc:title>
    <dc:creator>Dirección de Atención al Ciudadano (DAC)</dc:creator>
  </office:meta>
</office:document-meta>
XML;

        $styles = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<office:document-styles xmlns:office="urn:oasis:names:tc:opendocument:xmlns:office:1.0"
                        xmlns:style="urn:oasis:names:tc:opendocument:xmlns:style:1.0"
                        xmlns:text="urn:oasis:names:tc:opendocument:xmlns:text:1.0"
                        xmlns:fo="urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0"
                        office:version="1.2">
  <office:styles>
    <style:default-style style:family="paragraph">
      <style:paragraph-properties fo:line-height="120%" fo:margin-bottom="0.22cm"/>
      <style:text-properties style:font-name="Arial" fo:font-family="Arial, Liberation Sans, sans-serif" fo:font-size="11pt" fo:language="es" fo:country="VE"/>
    </style:default-style>
    <style:style style:name="HeaderCenter" style:family="paragraph">
      <style:paragraph-properties fo:text-align="center" fo:margin-bottom="0.06cm"/>
      <style:text-properties fo:font-size="9.5pt" fo:font-weight="bold" fo:color="#0F2340"/>
    </style:style>
    <style:style style:name="HeaderNote" style:family="paragraph">
      <style:paragraph-properties fo:text-align="center" fo:border-bottom="1pt solid #1565C0" fo:padding-bottom="0.12cm" fo:margin-bottom="0.3cm"/>
      <style:text-properties fo:font-size="8pt" fo:font-style="italic" fo:color="#64748B"/>
    </style:style>
    <style:style style:name="FooterLine" style:family="paragraph">
      <style:paragraph-properties fo:text-align="center" fo:border-top="0.75pt solid #CBD5E1" fo:padding-top="0.1cm" fo:margin-top="0.2cm" fo:margin-bottom="0.04cm"/>
      <style:text-properties fo:font-size="8pt" fo:color="#64748B"/>
    </style:style>
    <style:style style:name="FooterNote" style:family="paragraph">
      <style:paragraph-properties fo:text-align="center"/>
      <style:text-properties fo:font-size="7.5pt" fo:font-style="italic" fo:color="#94A3B8"/>
    </style:style>
  </office:styles>
  <office:automatic-styles>
    <style:page-layout style:name="pm1">
      <style:page-layout-properties fo:page-width="21.59cm" fo:page-height="27.94cm"
        fo:margin-top="2.2cm" fo:margin-bottom="2.2cm" fo:margin-left="2.2cm" fo:margin-right="2.2cm"/>
      <style:header-style>
        <style:header-footer-properties fo:min-height="1.4cm" fo:margin-bottom="0.4cm"/>
      </style:header-style>
      <style:footer-style>
        <style:header-footer-properties fo:min-height="1.2cm" fo:margin-top="0.4cm"/>
      </style:footer-style>
    </style:page-layout>
  </office:automatic-styles>
  <office:master-styles>
    <style:master-page style:name="Standard" style:page-layout-name="pm1">
      <style:header>
        <text:p text:style-name="HeaderCenter">REPÚBLICA BOLIVARIANA DE VENEZUELA</text:p>
        <text:p text:style-name="HeaderCenter">ESTADO PORTUGUESA · MUNICIPIO PÁEZ</text:p>
        <text:p text:style-name="HeaderNote">[ENCABEZADO EDITABLE: Si representa una Comuna, Consejo Comunal, Órgano o Ente, sustituya este texto por su membrete oficial. Eliminar si no aplica lo antes mencinado]</text:p>
      </style:header>
      <style:footer>
        <text:p text:style-name="FooterLine">[PIE DE PÁGINA EDITABLE] Dirección: {$x($d['direccion'])} · Teléfono: {$x($d['telefono'])} · Correo: {$x($d['correo'])}</text:p>
        <text:p text:style-name="FooterNote">(Puede personalizar este pie de página con los datos de contacto de su persona, comuna o institución)</text:p>
      </style:footer>
    </style:master-page>
  </office:master-styles>
</office:document-styles>
XML;

        $lineasNarracion = preg_split('/\r\n|\r|\n/', $d['narracion']) ?: [''];
        $xmlNarracion = '';
        foreach ($lineasNarracion as $linea) {
            $textoLinea = trim($linea);
            if ($textoLinea === '') {
                $xmlNarracion .= '<text:p text:style-name="Justify"/>';
                continue;
            }
            $xmlNarracion .= '<text:p text:style-name="Justify">'.$x($textoLinea).'</text:p>';
        }

        $xmlExpediente = $d['expediente'] !== ''
            ? '<text:p text:style-name="ExpRight">Expediente N°: '.$x($d['expediente']).'</text:p>'
            : '';

        $content = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<office:document-content xmlns:office="urn:oasis:names:tc:opendocument:xmlns:office:1.0"
                         xmlns:style="urn:oasis:names:tc:opendocument:xmlns:style:1.0"
                         xmlns:text="urn:oasis:names:tc:opendocument:xmlns:text:1.0"
                         xmlns:table="urn:oasis:names:tc:opendocument:xmlns:table:1.0"
                         xmlns:fo="urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0"
                         office:version="1.2">
  <office:automatic-styles>
    <style:style style:name="Right" style:family="paragraph">
      <style:paragraph-properties fo:text-align="end" fo:margin-bottom="0.3cm"/>
    </style:style>
    <style:style style:name="ExpRight" style:family="paragraph">
      <style:paragraph-properties fo:text-align="end" fo:margin-bottom="0.25cm"/>
      <style:text-properties fo:font-weight="bold" fo:color="#1565C0"/>
    </style:style>
    <style:style style:name="BoldNoGap" style:family="paragraph">
      <style:paragraph-properties fo:margin-bottom="0.06cm"/>
      <style:text-properties fo:font-weight="bold"/>
    </style:style>
    <style:style style:name="Despacho" style:family="paragraph">
      <style:paragraph-properties fo:margin-bottom="0.45cm"/>
      <style:text-properties fo:font-style="italic" fo:color="#475569"/>
    </style:style>
    <style:style style:name="Titulo" style:family="paragraph">
      <style:paragraph-properties fo:text-align="center" fo:border-bottom="1pt solid #0F2340" fo:padding-bottom="0.12cm" fo:margin-bottom="0.45cm"/>
      <style:text-properties fo:font-size="12pt" fo:font-weight="bold" fo:color="#0F2340"/>
    </style:style>
    <style:style style:name="Subtitulo" style:family="paragraph">
      <style:paragraph-properties fo:margin-top="0.2cm" fo:margin-bottom="0.18cm"/>
      <style:text-properties fo:font-weight="bold" fo:color="#1565C0"/>
    </style:style>
    <style:style style:name="Justify" style:family="paragraph">
      <style:paragraph-properties fo:text-align="justify" fo:line-height="125%" fo:margin-bottom="0.26cm"/>
    </style:style>
    <style:style style:name="BoldSpan" style:family="text">
      <style:text-properties fo:font-weight="bold"/>
    </style:style>
    <style:style style:name="SigLine" style:family="paragraph">
      <style:paragraph-properties fo:text-align="center" fo:border-top="1pt solid #0F2340" fo:padding-top="0.12cm" fo:margin-left="0.5cm" fo:margin-right="0.5cm" fo:margin-top="1.8cm" fo:margin-bottom="0.08cm"/>
      <style:text-properties fo:font-size="10pt" fo:font-weight="bold"/>
    </style:style>
    <style:style style:name="SigMeta" style:family="paragraph">
      <style:paragraph-properties fo:text-align="center" fo:margin-bottom="0.04cm"/>
      <style:text-properties fo:font-size="9pt"/>
    </style:style>
    <style:style style:name="SigTable" style:family="table">
      <style:table-properties style:width="17.1cm" table:align="margins"/>
    </style:style>
    <style:style style:name="SigCol1" style:family="table-column">
      <style:table-column-properties style:column-width="9.5cm"/>
    </style:style>
    <style:style style:name="SigCol2" style:family="table-column">
      <style:table-column-properties style:column-width="7.6cm"/>
    </style:style>
    <style:style style:name="SigCell" style:family="table-cell">
      <style:table-cell-properties fo:border="none" fo:padding="0.1cm" style:vertical-align="bottom"/>
    </style:style>
  </office:automatic-styles>
  <office:body>
    <office:text>
      <text:p text:style-name="Right">Acarigua, {$x($d['fecha_texto'])}</text:p>
      {$xmlExpediente}
      <text:p text:style-name="BoldNoGap">Ciudadano(a):</text:p>
      <text:p text:style-name="BoldNoGap">Contralor(a) del Municipio Páez</text:p>
      <text:p text:style-name="BoldNoGap">Dirección de Atención al Ciudadano (DAC)</text:p>
      <text:p text:style-name="Despacho">Su Despacho. —</text:p>

      <text:p text:style-name="Titulo">CARTA DE EXPOSICIÓN DE MOTIVOS</text:p>

      <text:p text:style-name="Justify">Quien suscribe, <text:span text:style-name="BoldSpan">{$x($d['nombre'])}</text:span>, mayor de edad, titular de la Cédula de Identidad / Pasaporte N° <text:span text:style-name="BoldSpan">{$x($d['cedula'])}</text:span>, domiciliado(a) en <text:span text:style-name="BoldSpan">{$x($d['direccion'])}</text:span>, correo electrónico <text:span text:style-name="BoldSpan">{$x($d['correo'])}</text:span>, teléfono de contacto <text:span text:style-name="BoldSpan">{$x($d['telefono'])}</text:span>, ante usted acudo respetuosamente con el objeto de exponer de manera amplia, detallada y circunstanciada los hechos que fundamentan el presente trámite:</text:p>

      <text:p text:style-name="Subtitulo">DESCRIPCIÓN DETALLADA DE LOS HECHOS:</text:p>

      {$xmlNarracion}

      <text:p text:style-name="Justify">Declaro bajo juramento que los hechos y datos aquí expuestos son fidedignos y que cualquier falsedad involucra las sanciones previstas en la ley. Consigno la presente Carta de Exposición de Motivos debidamente firmada y con mi huella dactilar ante la Dirección de Atención al Ciudadano de la Contraloría del Municipio Páez, dentro del lapso de cinco (5) días hábiles improrrogables correspondiente a la fase "En tramitación", para los fines legales consiguientes.</text:p>

      <text:p text:style-name="Justify">Atentamente,</text:p>

      <table:table table:style-name="SigTable">
        <table:table-column table:style-name="SigCol1"/>
        <table:table-column table:style-name="SigCol2"/>
        <table:table-row>
          <table:table-cell table:style-name="SigCell">
            <text:p text:style-name="SigLine">FIRMA DEL DENUNCIANTE / SOLICITANTE</text:p>
            <text:p text:style-name="SigMeta">Nombres y Apellidos: {$x($d['nombre'])}</text:p>
            <text:p text:style-name="SigMeta">C.I. / Pasaporte: {$x($d['cedula'])}</text:p>
            <text:p text:style-name="SigMeta">Teléfono: {$x($d['telefono'])}</text:p>
          </table:table-cell>
          <table:table-cell table:style-name="SigCell">
            <text:p text:style-name="SigLine">HUELLA DACTILAR</text:p>
            <text:p text:style-name="SigMeta">(Estampar pulgar derecho)</text:p>
          </table:table-cell>
        </table:table-row>
      </table:table>
    </office:text>
  </office:body>
</office:document-content>
XML;

        // En ODF, "mimetype" debe ir como primera entrada y sin comprimir (método STORE = 0).
        return self::empaquetarZip([
            'mimetype' => $mimetype,
            'META-INF/manifest.xml' => $manifest,
            'meta.xml' => $meta,
            'styles.xml' => $styles,
            'content.xml' => $content,
        ], true);
    }

    /**
     * @param  array<string, string>  $datos
     * @return array<string, string>
     */
    private static function normalizarDatos(array $datos): array
    {
        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];
        $ahora = now()->timezone('America/Caracas');
        $fechaTexto = $ahora->day.' de '.($meses[$ahora->month] ?? '').' de '.$ahora->year;

        $guiaHechos = "[ELIMINAR DESPUÉS DE LEER ATENTAMENTE: Describa o continue aquí de manera amplia, cronológica y detallada los hechos presuntamente irregulares, indicando fecha(s), lugar(es), dependencia u organismo, personas involucradas, montos si los hubiere, y los soportes o pruebas con que cuenta.";
        $narracion = trim((string) ($datos['narracion'] ?? ''));
        if ($narracion === '') {
            $narracion = $guiaHechos."\n\n"
                ."Puede agregar tantas páginas como sean necesarias para plasmar toda la información relevante.]";
        } else {
            $narracion = $guiaHechos."]\n\n".$narracion;
        }

        return [
            'nombre' => trim((string) ($datos['nombre'] ?? '')) ?: '[Nombres y Apellidos completos]',
            'cedula' => trim((string) ($datos['cedula'] ?? '')) ?: 'V-XX.XXX.XXX',
            'direccion' => trim((string) ($datos['direccion'] ?? '')) ?: '[Dirección de habitación], Municipio Páez, Estado Portuguesa',
            'telefono' => trim((string) ($datos['telefono'] ?? '')) ?: '[04XX-XXXXXXX]',
            'correo' => trim((string) ($datos['correo'] ?? '')) ?: '[correo@gmail.com]',
            'expediente' => trim((string) ($datos['expediente'] ?? '')),
            'narracion' => $narracion,
            'fecha_texto' => $fechaTexto,
        ];
    }

    /**
     * Empaqueta archivos en memoria como ZIP estándar usando ZipArchive si está disponible
     * o un escritor ZIP puro PHP (método STORE = 0) como respaldo garantizado.
     *
     * @param  array<string, string>  $archivos
     */
    private static function empaquetarZip(array $archivos, bool $forzarStorePrimero = false): string
    {
        if (class_exists(\ZipArchive::class) && ! $forzarStorePrimero) {
            $tmp = tempnam(sys_get_temp_dir(), 'cgp_doc_');
            $zip = new \ZipArchive();
            if ($zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                foreach ($archivos as $nombre => $contenido) {
                    $zip->addFromString($nombre, $contenido);
                }
                $zip->close();
                $bin = (string) file_get_contents($tmp);
                @unlink($tmp);

                return $bin;
            }
            @unlink($tmp);
        }

        return self::crearZipStorePuro($archivos);
    }

    /**
     * Escritor ZIP mínimo (CRC32 + STORE método 0) compatible con Word, LibreOffice,
     * OnlyOffice, Google Docs y cualquier extractor ZIP.
     *
     * @param  array<string, string>  $archivos
     */
    private static function crearZipStorePuro(array $archivos): string
    {
        $data = '';
        $central = '';
        $offset = 0;
        $count = 0;

        foreach ($archivos as $nombre => $contenido) {
            $nombre = str_replace('\\', '/', $nombre);
            $len = strlen($contenido);
            $crc = crc32($contenido);
            $nameLen = strlen($nombre);

            // Local file header
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50, // signature
                20,         // version needed
                0,          // general purpose bit flag
                0,          // compression method (0 = STORE)
                0,          // last mod file time
                0,          // last mod file date
                $crc,       // crc-32
                $len,       // compressed size
                $len,       // uncompressed size
                $nameLen,   // file name length
                0           // extra field length
            );

            $data .= $localHeader.$nombre.$contenido;

            // Central directory header
            $central .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50, // signature
                20,         // version made by
                20,         // version needed
                0,          // flags
                0,          // method (0 = STORE)
                0,          // time
                0,          // date
                $crc,       // crc-32
                $len,       // compressed size
                $len,       // uncompressed size
                $nameLen,   // file name length
                0,          // extra length
                0,          // comment length
                0,          // disk number start
                0,          // internal file attributes
                0,          // external file attributes
                $offset     // relative offset of local header
            ).$nombre;

            $offset += strlen($localHeader) + $nameLen + $len;
            $count++;
        }

        $centralLen = strlen($central);
        $eocd = pack(
            'VvvvvVVv',
            0x06054B50, // end of central dir signature
            0,          // number of this disk
            0,          // disk where central directory starts
            $count,     // entries on this disk
            $count,     // total entries
            $centralLen,
            $offset,
            0           // comment length
        );

        return $data.$central.$eocd;
    }
}
