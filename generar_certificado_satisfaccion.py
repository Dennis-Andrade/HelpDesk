#!/usr/bin/env python3
from __future__ import annotations

import zipfile
from pathlib import Path
from xml.sax.saxutils import escape

OUTPUT_DOCX = "Plantilla_Certificado_de_Satisfaccion_Helpdesk.docx"


def paragraph(
    text: str,
    *,
    align: str = "both",
    bold: bool = False,
    size: int = 24,
    spacing_before: int = 0,
    spacing_after: int = 120,
) -> str:
    align_xml = {
        "left": "left",
        "center": "center",
        "right": "right",
        "both": "both",
    }[align]
    bold_xml = "<w:b/>" if bold else ""
    run_props = (
        "<w:rPr>"
        f"{bold_xml}"
        f"<w:sz w:val=\"{size}\"/>"
        f"<w:szCs w:val=\"{size}\"/>"
        "<w:rFonts w:ascii=\"Times New Roman\" w:hAnsi=\"Times New Roman\" "
        "w:cs=\"Times New Roman\"/>"
        "</w:rPr>"
    )
    return (
        "<w:p>"
        "<w:pPr>"
        f"<w:jc w:val=\"{align_xml}\"/>"
        f"<w:spacing w:before=\"{spacing_before}\" w:after=\"{spacing_after}\" "
        "w:line=\"360\" w:lineRule=\"auto\"/>"
        "</w:pPr>"
        f"<w:r>{run_props}<w:t xml:space=\"preserve\">{escape(text)}</w:t></w:r>"
        "</w:p>"
    )


def blank_paragraph(spacing_after: int = 120) -> str:
    return (
        "<w:p>"
        "<w:pPr>"
        f"<w:spacing w:after=\"{spacing_after}\" w:line=\"360\" w:lineRule=\"auto\"/>"
        "</w:pPr>"
        '<w:r><w:t xml:space="preserve"></w:t></w:r>'
        "</w:p>"
    )


def build_document_xml() -> str:
    body = []
    body.append(paragraph("[NOMBRE DE LA EMPRESA O INSTITUCION]", align="center", bold=True, size=26, spacing_after=60))
    body.append(paragraph("RUC: [____________________]", align="center", spacing_after=40))
    body.append(paragraph("Direccion: [__________________________________________________________]", align="center", spacing_after=40))
    body.append(paragraph("Telefono: [____________________]    Correo: [____________________]", align="center", spacing_after=180))
    body.append(paragraph("CERTIFICADO DE SATISFACCION", align="center", bold=True, size=28, spacing_after=120))
    body.append(paragraph("Asunto: Certificacion de conformidad del proyecto desarrollado", align="left", bold=True, spacing_after=180))
    body.append(blank_paragraph(120))
    body.append(paragraph("A quien corresponda:", align="left", bold=True, spacing_after=180))
    body.append(paragraph("DATOS REFERENCIALES DEL PROYECTO", align="left", bold=True, spacing_after=80))
    body.append(paragraph("Estudiante: [NOMBRES Y APELLIDOS COMPLETOS]", align="left", spacing_after=40))
    body.append(paragraph("Cedula: [________________________]", align="left", spacing_after=40))
    body.append(paragraph("Carrera: [____________________________________________________]", align="left", spacing_after=40))
    body.append(paragraph("Institucion de educacion superior: [____________________________________]", align="left", spacing_after=40))
    body.append(paragraph("Tema del proyecto: [Desarrollo e implementacion de un sistema Helpdesk con APIs web para la empresa VIP G]", align="left", spacing_after=40))
    body.append(paragraph("Periodo de ejecucion: [Desde ____________ hasta ____________]", align="left", spacing_after=180))
    body.append(
        paragraph(
            "Por medio del presente, yo [NOMBRE DEL REPRESENTANTE O JEFE INMEDIATO], "
            "portador(a) de la cedula de identidad No. [________________________], "
            "en calidad de [CARGO] de [NOMBRE DE LA EMPRESA O INSTITUCION], certifico "
            "que el estudiante antes mencionado desarrollo satisfactoriamente el proyecto "
            "de titulacion descrito en el apartado anterior, mismo que fue ejecutado en "
            "beneficio de esta entidad.",
            align="both",
        )
    )
    body.append(
        paragraph(
            "Se deja constancia de que el trabajo realizado cumplio con los requerimientos "
            "planteados por la empresa y aporto al mejoramiento de la gestion de procesos "
            "internos, permitiendo fortalecer el registro, seguimiento, control de solicitudes "
            "y organizacion documental de las areas involucradas.",
            align="both",
        )
    )
    body.append(
        paragraph(
            "Asimismo, se reconoce que la solucion propuesta resulto util, pertinente y "
            "funcional para la operacion institucional, evidenciando conformidad con el "
            "desempeno, responsabilidad y resultados obtenidos durante su desarrollo e implementacion.",
            align="both",
        )
    )
    body.append(
        paragraph(
            "En virtud de lo expuesto, [NOMBRE DE LA EMPRESA O INSTITUCION] expresa su "
            "conformidad y satisfaccion con el trabajo ejecutado, por lo que se extiende "
            "el presente certificado a solicitud del interesado para fines academicos, "
            "administrativos y demas usos legales que correspondan.",
            align="both",
        )
    )
    body.append(blank_paragraph(240))
    body.append(
        paragraph(
            "Lugar y fecha: [CIUDAD], ____ de __________________ de 2026",
            align="right",
            spacing_after=480,
        )
    )
    body.append(blank_paragraph(480))
    body.append(blank_paragraph(480))
    body.append(paragraph("__________________________________", align="center", spacing_after=60))
    body.append(paragraph("[NOMBRE DEL RESPONSABLE]", align="center", bold=True, spacing_after=60))
    body.append(paragraph("[CARGO]", align="center", spacing_after=60))
    body.append(paragraph("[NOMBRE DE LA EMPRESA O INSTITUCION]", align="center", spacing_after=60))
    body.append(paragraph("Cedula: ____________________", align="center", spacing_after=60))
    body.append(paragraph("Correo: ____________________", align="center", spacing_after=60))
    body.append(paragraph("Telefono: __________________", align="center", spacing_after=60))
    body.append(paragraph("Firma y sello", align="center", bold=True, spacing_after=60))

    sect_pr = (
        "<w:sectPr>"
        "<w:pgSz w:w=\"12240\" w:h=\"15840\"/>"
        "<w:pgMar w:top=\"1440\" w:right=\"1440\" w:bottom=\"1440\" "
        "w:left=\"1440\" w:header=\"708\" w:footer=\"708\" w:gutter=\"0\"/>"
        "<w:cols w:space=\"708\"/>"
        "<w:docGrid w:linePitch=\"360\"/>"
        "</w:sectPr>"
    )

    return (
        "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        "<w:document xmlns:wpc=\"http://schemas.microsoft.com/office/word/2010/wordprocessingCanvas\" "
        "xmlns:mc=\"http://schemas.openxmlformats.org/markup-compatibility/2006\" "
        "xmlns:o=\"urn:schemas-microsoft-com:office:office\" "
        "xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\" "
        "xmlns:m=\"http://schemas.openxmlformats.org/officeDocument/2006/math\" "
        "xmlns:v=\"urn:schemas-microsoft-com:vml\" "
        "xmlns:wp14=\"http://schemas.microsoft.com/office/word/2010/wordprocessingDrawing\" "
        "xmlns:wp=\"http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing\" "
        "xmlns:w10=\"urn:schemas-microsoft-com:office:word\" "
        "xmlns:w=\"http://schemas.openxmlformats.org/wordprocessingml/2006/main\" "
        "xmlns:w14=\"http://schemas.microsoft.com/office/word/2010/wordml\" "
        "xmlns:wpg=\"http://schemas.microsoft.com/office/word/2010/wordprocessingGroup\" "
        "xmlns:wpi=\"http://schemas.microsoft.com/office/word/2010/wordprocessingInk\" "
        "xmlns:wne=\"http://schemas.microsoft.com/office/word/2006/wordml\" "
        "xmlns:wps=\"http://schemas.microsoft.com/office/word/2010/wordprocessingShape\" "
        "mc:Ignorable=\"w14 wp14\">"
        "<w:body>"
        + "".join(body)
        + sect_pr
        + "</w:body></w:document>"
    )


def build_core_xml() -> str:
    return (
        "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        "<cp:coreProperties "
        "xmlns:cp=\"http://schemas.openxmlformats.org/package/2006/metadata/core-properties\" "
        "xmlns:dc=\"http://purl.org/dc/elements/1.1/\" "
        "xmlns:dcterms=\"http://purl.org/dc/terms/\" "
        "xmlns:dcmitype=\"http://purl.org/dc/dcmitype/\" "
        "xmlns:xsi=\"http://www.w3.org/2001/XMLSchema-instance\">"
        "<dc:title>Certificado de satisfaccion Helpdesk VIP G</dc:title>"
        "<dc:creator>Codex</dc:creator>"
        "<cp:lastModifiedBy>Codex</cp:lastModifiedBy>"
        "<cp:revision>1</cp:revision>"
        "<dcterms:created xsi:type=\"dcterms:W3CDTF\">2026-04-29T00:00:00Z</dcterms:created>"
        "<dcterms:modified xsi:type=\"dcterms:W3CDTF\">2026-04-29T00:00:00Z</dcterms:modified>"
        "</cp:coreProperties>"
    )


def build_app_xml() -> str:
    return (
        "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        "<Properties xmlns=\"http://schemas.openxmlformats.org/officeDocument/2006/extended-properties\" "
        "xmlns:vt=\"http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes\">"
        "<Application>Microsoft Office Word</Application>"
        "</Properties>"
    )


def build_content_types_xml() -> str:
    return (
        "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        "<Types xmlns=\"http://schemas.openxmlformats.org/package/2006/content-types\">"
        "<Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/>"
        "<Default Extension=\"xml\" ContentType=\"application/xml\"/>"
        "<Override PartName=\"/word/document.xml\" "
        "ContentType=\"application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml\"/>"
        "<Override PartName=\"/word/styles.xml\" "
        "ContentType=\"application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml\"/>"
        "<Override PartName=\"/docProps/core.xml\" "
        "ContentType=\"application/vnd.openxmlformats-package.core-properties+xml\"/>"
        "<Override PartName=\"/docProps/app.xml\" "
        "ContentType=\"application/vnd.openxmlformats-officedocument.extended-properties+xml\"/>"
        "</Types>"
    )


def build_package_rels_xml() -> str:
    return (
        "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">"
        "<Relationship Id=\"rId1\" "
        "Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument\" "
        "Target=\"word/document.xml\"/>"
        "<Relationship Id=\"rId2\" "
        "Type=\"http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties\" "
        "Target=\"docProps/core.xml\"/>"
        "<Relationship Id=\"rId3\" "
        "Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties\" "
        "Target=\"docProps/app.xml\"/>"
        "</Relationships>"
    )


def build_document_rels_xml() -> str:
    return (
        "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">"
        "<Relationship Id=\"rId1\" "
        "Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" "
        "Target=\"styles.xml\"/>"
        "</Relationships>"
    )


def build_styles_xml() -> str:
    return (
        "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        "<w:styles xmlns:w=\"http://schemas.openxmlformats.org/wordprocessingml/2006/main\">"
        "<w:docDefaults>"
        "<w:rPrDefault><w:rPr>"
        "<w:rFonts w:ascii=\"Times New Roman\" w:hAnsi=\"Times New Roman\" w:cs=\"Times New Roman\"/>"
        "<w:sz w:val=\"24\"/><w:szCs w:val=\"24\"/>"
        "</w:rPr></w:rPrDefault>"
        "<w:pPrDefault><w:pPr><w:spacing w:after=\"120\" w:line=\"360\" w:lineRule=\"auto\"/></w:pPr></w:pPrDefault>"
        "</w:docDefaults>"
        "<w:style w:type=\"paragraph\" w:default=\"1\" w:styleId=\"Normal\">"
        "<w:name w:val=\"Normal\"/>"
        "<w:qFormat/>"
        "</w:style>"
        "</w:styles>"
    )


def generate_docx() -> Path:
    output = Path(OUTPUT_DOCX)
    files = {
        "[Content_Types].xml": build_content_types_xml().encode("utf-8"),
        "_rels/.rels": build_package_rels_xml().encode("utf-8"),
        "docProps/core.xml": build_core_xml().encode("utf-8"),
        "docProps/app.xml": build_app_xml().encode("utf-8"),
        "word/document.xml": build_document_xml().encode("utf-8"),
        "word/styles.xml": build_styles_xml().encode("utf-8"),
        "word/_rels/document.xml.rels": build_document_rels_xml().encode("utf-8"),
    }

    with zipfile.ZipFile(output, "w", compression=zipfile.ZIP_DEFLATED) as target:
        for name, data in files.items():
            target.writestr(name, data)

    return output


if __name__ == "__main__":
    path = generate_docx()
    print(path)
