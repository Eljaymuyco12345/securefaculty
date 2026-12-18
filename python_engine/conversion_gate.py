import os
import sys
import json
import re
import argparse
import zipfile
import uuid
from datetime import datetime

# Import image and document libraries
try:
    from PIL import Image
except ImportError:
    Image = None

try:
    import pypdf
except ImportError:
    pypdf = None

try:
    import docx
except ImportError:
    docx = None

try:
    from reportlab.lib.pagesizes import A4
    from reportlab.platypus import (
        SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, Image as RLImage
    )
    from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
    from reportlab.lib import colors
    from reportlab.lib.enums import TA_CENTER, TA_LEFT, TA_RIGHT, TA_JUSTIFY
    import html
except ImportError:
    pass

try:
    import requests
except ImportError:
    requests = None


MONTH_MAP = {
    'january': 1, 'jan': 1,
    'february': 2, 'feb': 2,
    'march': 3, 'mar': 3,
    'april': 4, 'apr': 4,
    'may': 5,
    'june': 6, 'jun': 6,
    'july': 7, 'jul': 7,
    'august': 8, 'aug': 8,
    'september': 9, 'sep': 9, 'sept': 9,
    'october': 10, 'oct': 10,
    'november': 11, 'nov': 11,
    'december': 12, 'dec': 12
}


def normalize_date_iso(raw_str):
    if not raw_str or not isinstance(raw_str, str):
        return ""
    s = raw_str.strip()
    m_iso = re.match(r'^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$', s)
    if m_iso:
        y, m, d = int(m_iso.group(1)), int(m_iso.group(2)), int(m_iso.group(3))
        if 1950 <= y <= 2099 and 1 <= m <= 12 and 1 <= d <= 31:
            return f"{y:04d}-{m:02d}-{d:02d}"

    m1 = re.search(r'([A-Za-z]+)\s+(\d{1,2})(?:st|nd|rd|th)?,\s*(\d{4})', s)
    if m1:
        mon_str = m1.group(1).lower()
        if mon_str in MONTH_MAP:
            m = MONTH_MAP[mon_str]
            d = int(m1.group(2))
            y = int(m1.group(3))
            if 1950 <= y <= 2099 and 1 <= d <= 31:
                return f"{y:04d}-{m:02d}-{d:02d}"

    m2 = re.search(r'(\d{1,2})(?:st|nd|rd|th)?\s+(?:day\s+of\s+)?([A-Za-z]+),?\s*(\d{4})', s)
    if m2:
        d = int(m2.group(1))
        mon_str = m2.group(2).lower()
        y = int(m2.group(3))
        if mon_str in MONTH_MAP and 1950 <= y <= 2099 and 1 <= d <= 31:
            return f"{y:04d}-{MONTH_MAP[mon_str]:02d}-{d:02d}"

    m3 = re.search(r'(\d{1,2})[/-](\d{1,2})[/-](\d{4})', s)
    if m3:
        n1, n2, y = int(m3.group(1)), int(m3.group(2)), int(m3.group(3))
        if 1950 <= y <= 2099:
            if n1 > 12 and 1 <= n2 <= 12 and 1 <= n1 <= 31:
                # n1 is day, n2 is month (DD/MM/YYYY or DD-MM-YYYY)
                return f"{y:04d}-{n2:02d}-{n1:02d}"
            elif 1 <= n1 <= 12 and 1 <= n2 <= 31:
                # n1 is month, n2 is day (MM/DD/YYYY or MM-DD-YYYY)
                return f"{y:04d}-{n1:02d}-{n2:02d}"

    return ""


def extract_dates(text):
    """Find dates in standard, Philippine, and ISO formats, normalized to ISO YYYY-MM-DD.
    Returns empty string if no authentic date is detected (prevents false upload-date stamping)."""
    months = r"(?:January|February|March|April|May|June|July|August|September|October|November|December|Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sep|Oct|Nov|Dec)"
    patterns = [
        rf"\b({months}\s+\d{{1,2}}(?:st|nd|rd|th)?,\s*\d{{4}})\b",
        rf"\b(\d{{1,2}}(?:st|nd|rd|th)?\s+(?:day\s+of\s+)?{months},?\s*\d{{4}})\b",
        rf"\b({months}\s+\d{{1,2}}\s*[-–]\s*\d{{1,2}},?\s*\d{{4}})\b",
        r"\b(\d{4}-\d{2}-\d{2})\b",
        r"\b(\d{1,2}[/-]\d{1,2}[/-]\d{4})\b",
    ]
    for pat in patterns:
        m = re.search(pat, text, re.IGNORECASE)
        if m:
            raw_cand = m.group(1).strip()
            norm = normalize_date_iso(raw_cand)
            if norm:
                return norm
    return ""


def extract_title(text, lines):
    """Extract certificate or document title"""
    cert_patterns = [
        r"(Certificate\s+of\s+[A-Za-z\s]+)",
        r"(Certificato\s+de\s+[A-Za-z\s]+)",
        r"(Placque\s+of\s+[A-Za-z\s]+)",
        r"(Diploma\s+in\s+[A-Za-z\s]+)",
        r"(Special\s+Order\s+No\.\s*[0-9\-]+)",
        r"(Notice\s+of\s+Salary\s+Adjustment)",
    ]
    for pat in cert_patterns:
        m = re.search(pat, text, re.IGNORECASE)
        if m:
            title = m.group(1).strip()
            # Clean trailing noise
            title = re.split(r'(\bis\s+awarded\b|\bpresented\s+to\b|\bthis\s+is\b|\n)', title, flags=re.IGNORECASE)[0]
            if len(title) > 8 and len(title) < 90:
                return title.strip()

    # Search prominent lines
    for line in lines[:8]:
        l = line.strip()
        if any(kw in l.lower() for kw in ['certificate', 'training', 'seminar', 'workshop', 'symposium', 'conferment', 'recognition']):
            if len(l) < 90 and len(l) > 5:
                return l

    # If first lines look like research title
    for line in lines[:5]:
        l = line.strip()
        if len(l) > 15 and not any(kw in l.lower() for kw in ['republic', 'philippines', 'university', 'college', 'campus']):
            return l

    return "Academic Document / Certificate"


def extract_issuer(text, lines):
    """Extract issuing authority or organization"""
    known_issuers = [
        ("Iloilo State University of Fisheries Science and Technology", "ISUFST"),
        ("Department of Information and Communications Technology", "DICT"),
        ("Commission on Higher Education", "CHED"),
        ("Department of Science and Technology", "DOST"),
        ("Technical Education and Skills Development Authority", "TESDA"),
        ("Philippine Society of Information Technology Educators", "PSITE"),
        ("Institute of Electrical and Electronics Engineers", "IEEE"),
        ("Association for Computing Machinery", "ACM"),
        ("National Privacy Commission", "NPC"),
        ("Civil Service Commission", "CSC"),
        ("Google Cloud", "Google"),
        ("Amazon Web Services", "AWS"),
        ("Microsoft", "Microsoft"),
        ("Cisco Systems", "Cisco"),
        ("Oracle Corporation", "Oracle"),
        ("Coursera", "Coursera"),
    ]
    for full, short in known_issuers:
        if full.lower() in text.lower() or short.lower() in text.lower():
            return full

    # Regex for University / College / Organization
    issuer_patterns = [
        r"([A-Z][A-Za-z\s]+(?:University|College|Institute|Academy|Department|Association|Council|Foundation))",
    ]
    for pat in issuer_patterns:
        m = re.search(pat, text)
        if m:
            cand = m.group(1).strip()
            if len(cand) > 10 and len(cand) < 90:
                return cand

    # Check top lines
    for line in lines[:6]:
        l = line.strip()
        if any(kw in l.lower() for kw in ['university', 'college', 'department', 'institute', 'ched', 'dict', 'dost']):
            return l

    return "CICI Department / Sponsoring Agency"


def infer_category(text, title):
    """Categorize document into standard academic classifications"""
    combined = (text + " " + title).lower()
    if any(kw in combined for kw in ['grade sheet', 'gradesheet', 'grading sheet', 'class record', 'final grades', 'grade report', 'report of grades', 'student grades']):
        return "Grade Sheets"
    elif any(kw in combined for kw in ['syllabus', 'syllabi', 'course syllabus', 'course outline']):
        return "Syllabus"
    elif any(kw in combined for kw in ['educational attainment', 'education attainment', 'diploma', 'transcript of records', 'bachelor of', 'master of', 'doctor of']):
        return "Educational Attainment"
    elif any(kw in combined for kw in ['eligibility', 'civil service', 'csc eligibility', 'prc', 'board passer', 'licensure']):
        return "Eligibility"
    elif any(kw in combined for kw in ['module', 'instructional material', 'courseware', 'learning material', 'manual', 'curriculum', 'lecture note']):
        return "Instructional Material"
    elif any(kw in combined for kw in ['research', 'journal', 'ieee', 'publication', 'paper', 'conference proceedings', 'author']):
        return "Research Publication"
    elif any(kw in combined for kw in ['training', 'bootcamp', 'course', 'competency', 'hands-on']):
        return "Training"
    elif any(kw in combined for kw in ['seminar', 'webinar', 'symposium', 'colloquium', 'forum']):
        return "Seminar"
    elif any(kw in combined for kw in ['workshop', 'hackathon']):
        return "Workshop"
    elif any(kw in combined for kw in ['award', 'appreciation', 'recognition', 'outstanding', 'honor', 'valedictorian']):
        return "Award"
    elif any(kw in combined for kw in ['appointment', 'promotion', 'service record', 'nbc 461', 'oath']):
        return "Academic Milestone"
    return "Seminar"


def optimize_image(image_path, max_dim=2200, max_bytes=4800000):
    """Dynamic Optimization: Keep image under 5MB OCR API payload constraint"""
    if Image is None:
        return image_path

    try:
        with Image.open(image_path) as img:
            # Convert RGBA to RGB
            if img.mode in ('RGBA', 'P', 'LA'):
                img = img.convert('RGB')

            w, h = img.size
            if max(w, h) > max_dim:
                scale = max_dim / float(max(w, h))
                img = img.resize((int(w * scale), int(h * scale)), Image.Resampling.LANCZOS)

            temp_dest = os.path.splitext(image_path)[0] + "_opt.jpg"
            quality = 90
            img.save(temp_dest, "JPEG", quality=quality, optimize=True)

            while os.path.getsize(temp_dest) > max_bytes and quality > 40:
                quality -= 10
                img.save(temp_dest, "JPEG", quality=quality, optimize=True)

            return temp_dest
    except Exception as e:
        sys.stderr.write(f"Optimization error: {e}\n")
        return image_path


def parse_docx_xml_fallback(file_path):
    """
    Zero-dependency pure Python DOCX parser using zipfile + xml.etree.ElementTree.
    Handles paragraph runs, word spacing, table cells, line breaks, tabs, and XML namespaces.
    Fault-tolerant: Returns empty string on empty or invalid archives without crashing.
    """
    import xml.etree.ElementTree as ET
    if not os.path.exists(file_path) or not zipfile.is_zipfile(file_path):
        return ""
    try:
        with zipfile.ZipFile(file_path, 'r') as zf:
            if 'word/document.xml' not in zf.namelist():
                return ""
            xml_content = zf.read('word/document.xml')
            tree = ET.fromstring(xml_content)

            def get_node_text(node):
                parts = []
                for elem in node.iter():
                    if elem.tag.endswith('}t') and elem.text:
                        parts.append(elem.text)
                    elif elem.tag.endswith('}tab'):
                        parts.append(" ")
                    elif elem.tag.endswith('}br'):
                        parts.append("\n")
                return "".join(parts).strip()

            blocks = []
            for child in tree.iter():
                if child.tag.endswith('}body'):
                    for el in child:
                        if el.tag.endswith('}p'):
                            txt = get_node_text(el)
                            if txt:
                                blocks.append(txt)
                        elif el.tag.endswith('}tbl'):
                            for tr in el.iter():
                                if tr.tag.endswith('}tr'):
                                    row_cells = []
                                    for tc in tr:
                                        if tc.tag.endswith('}tc'):
                                            cell_ps = [get_node_text(p) for p in tc.iter() if p.tag.endswith('}p')]
                                            cell_str = " ".join([cp for cp in cell_ps if cp]).strip()
                                            if cell_str:
                                                row_cells.append(cell_str)
                                    if row_cells:
                                        blocks.append(" | ".join(row_cells))
            if not blocks:
                # Secondary fallback: collect all w:p across the document tree
                for p in tree.iter():
                    if p.tag.endswith('}p'):
                        txt = get_node_text(p)
                        if txt:
                            blocks.append(txt)
            return "\n".join(blocks)
    except Exception as e:
        sys.stderr.write(f"DOCX XML fallback parse error: {e}\n")
        return ""


def _convert_via_libreoffice(input_path, output_pdf_path, timeout=30):
    """Use LibreOffice headless mode for exact DOCX/XLSX/XLS->PDF fidelity."""
    import shutil
    import subprocess
    import tempfile

    soffice = shutil.which("soffice")
    if not soffice and sys.platform.startswith("win"):
        for candidate in (
            r"C:\Program Files\LibreOffice\program\soffice.exe",
            r"C:\Program Files (x86)\LibreOffice\program\soffice.exe",
        ):
            if os.path.exists(candidate):
                soffice = candidate
                break
    if not soffice:
        return False

    abs_in = os.path.abspath(input_path)
    abs_out = os.path.abspath(output_pdf_path)
    out_dir = os.path.dirname(abs_out)
    base_name = os.path.splitext(os.path.basename(abs_in))[0] + ".pdf"
    expected_pdf = os.path.join(out_dir, base_name)

    try:
        with tempfile.TemporaryDirectory() as profile_dir:
            res = subprocess.run(
                [
                    soffice,
                    f"-env:UserInstallation=file:///{profile_dir.replace(os.sep, '/')}",
                    "--headless",
                    "--norestore",
                    "--convert-to",
                    "pdf",
                    "--outdir",
                    out_dir,
                    abs_in,
                ],
                capture_output=True,
                text=True,
                timeout=timeout,
            )
        if res.returncode == 0 and os.path.exists(expected_pdf) and os.path.getsize(expected_pdf) > 0:
            if os.path.abspath(expected_pdf) != abs_out:
                os.replace(expected_pdf, abs_out)
            return True
    except Exception:
        pass
    return False


def _convert_docx_via_libreoffice(docx_path, output_pdf_path, timeout=30):
    """Backwards-compatible wrapper for DOCX->PDF conversion via LibreOffice."""
    return _convert_via_libreoffice(docx_path, output_pdf_path, timeout=timeout)


def convert_excel_to_pdf(excel_path, output_pdf_path):
    """Convert .xlsx/.xls spreadsheet to PDF via LibreOffice headless mode."""
    if not os.path.exists(excel_path):
        return False
    return _convert_via_libreoffice(excel_path, output_pdf_path, timeout=45)


def parse_xlsx_xml_fallback(xlsx_path):
    """Pure Python XLSX cell text extractor using zipfile + xml.etree.ElementTree."""
    import xml.etree.ElementTree as ET
    try:
        with zipfile.ZipFile(xlsx_path, 'r') as zf:
            shared_strings = []
            if 'xl/sharedStrings.xml' in zf.namelist():
                ss_root = ET.fromstring(zf.read('xl/sharedStrings.xml'))
                for si in ss_root.iter():
                    if si.tag.endswith('}si') or si.tag == 'si':
                        parts = [t.text for t in si.iter() if (t.tag.endswith('}t') or t.tag == 't') and t.text]
                        shared_strings.append("".join(parts))

            sheet_names = sorted(
                n for n in zf.namelist()
                if n.startswith('xl/worksheets/sheet') and n.endswith('.xml')
            )
            lines = []
            for sname in sheet_names:
                root = ET.fromstring(zf.read(sname))
                for row in root.iter():
                    if not (row.tag.endswith('}row') or row.tag == 'row'):
                        continue
                    row_vals = []
                    for cell in row:
                        if not (cell.tag.endswith('}c') or cell.tag == 'c'):
                            continue
                        ctype = cell.attrib.get('t', '')
                        val_text = ''
                        for child in cell:
                            if child.tag.endswith('}v') or child.tag == 'v':
                                raw_v = child.text or ''
                                if ctype == 's' and raw_v.isdigit():
                                    idx = int(raw_v)
                                    val_text = shared_strings[idx] if idx < len(shared_strings) else raw_v
                                else:
                                    val_text = raw_v
                            elif child.tag.endswith('}is') or child.tag == 'is':
                                parts = [t.text for t in child.iter() if (t.tag.endswith('}t') or t.tag == 't') and t.text]
                                val_text = "".join(parts)
                        if val_text.strip():
                            row_vals.append(val_text.strip())
                    if row_vals:
                        lines.append(" | ".join(row_vals))
            return "\n".join(lines)
    except Exception:
        return ""


def convert_docx_to_pdf(docx_path, output_pdf_path):
    """
    Render DOCX document into a clean, immutable A4 PDF.
    Uses LibreOffice headless when available for exact header/logo/layout fidelity,
    falling back gracefully to ReportLab + XML parsing.
    """
    if not os.path.exists(docx_path):
        return False
    if _convert_docx_via_libreoffice(docx_path, output_pdf_path):
        return True
    try:
        from reportlab.lib.pagesizes import A4
        from reportlab.platypus import (
            SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, Image as RLImage
        )
        from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
        from reportlab.lib import colors
        from reportlab.lib.enums import TA_CENTER, TA_LEFT, TA_RIGHT, TA_JUSTIFY
        import html
    except ImportError:
        return False

    styles = getSampleStyleSheet()
    title_style = ParagraphStyle(
        'DocxTitle',
        parent=styles['Heading1'],
        fontName='Helvetica-Bold',
        fontSize=18,
        leading=22,
        textColor=colors.HexColor('#0f172a'),
        spaceAfter=12
    )
    h2_style = ParagraphStyle(
        'DocxH2',
        parent=styles['Heading2'],
        fontName='Helvetica-Bold',
        fontSize=14,
        leading=18,
        textColor=colors.HexColor('#1e293b'),
        spaceAfter=8
    )
    h3_style = ParagraphStyle(
        'DocxH3',
        parent=styles['Heading3'],
        fontName='Helvetica-Bold',
        fontSize=12,
        leading=16,
        textColor=colors.HexColor('#334155'),
        spaceAfter=6
    )
    body_style = ParagraphStyle(
        'DocxBody',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=10,
        leading=14,
        textColor=colors.HexColor('#334155'),
        spaceAfter=6
    )
    table_cell_style = ParagraphStyle(
        'DocxTableCell',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=9,
        leading=12,
        textColor=colors.HexColor('#1e293b')
    )

    story = []
    temp_extracted_images = []

    doc_parsed = False
    if docx is not None:
        try:
            doc = docx.Document(docx_path)
            for child in doc.element.body.iterchildren():
                if child.tag.endswith('p'):
                    p = docx.text.paragraph.Paragraph(child, doc)
                    txt = p.text.strip()
                    if not txt:
                        story.append(Spacer(1, 6))
                        continue
                    p_html = []
                    for r in p.runs:
                        t = html.escape(r.text)
                        if r.bold and r.italic:
                            t = f"<b><i>{t}</i></b>"
                        elif r.bold:
                            t = f"<b>{t}</b>"
                        elif r.italic:
                            t = f"<i>{t}</i>"
                        if r.underline:
                            t = f"<u>{t}</u>"
                        p_html.append(t)
                    p_str = "".join(p_html) if p_html else html.escape(txt)
                    st = body_style
                    if p.style and p.style.name:
                        sname = p.style.name.lower()
                        if 'title' in sname or 'heading 1' in sname:
                            st = title_style
                        elif 'heading 2' in sname:
                            st = h2_style
                        elif 'heading 3' in sname:
                            st = h3_style
                    story.append(Paragraph(p_str, st))
                    story.append(Spacer(1, 4))
                elif child.tag.endswith('tbl'):
                    t = docx.table.Table(child, doc)
                    data = []
                    for row in t.rows:
                        seen_cells = set()
                        rdata = []
                        for cell in row.cells:
                            if cell not in seen_cells:
                                seen_cells.add(cell)
                                rdata.append(Paragraph(html.escape(cell.text.strip()), table_cell_style))
                        if rdata:
                            data.append(rdata)
                    if data:
                        tbl = Table(data, colWidths=None)
                        tbl.setStyle(TableStyle([
                            ('GRID', (0,0), (-1,-1), 0.5, colors.HexColor('#cbd5e1')),
                            ('BACKGROUND', (0,0), (-1,0), colors.HexColor('#f1f5f9')),
                            ('VALIGN', (0,0), (-1,-1), 'TOP'),
                            ('TOPPADDING', (0,0), (-1,-1), 4),
                            ('BOTTOMPADDING', (0,0), (-1,-1), 4),
                        ]))
                        story.append(tbl)
                        story.append(Spacer(1, 8))
            doc_parsed = True
        except Exception:
            doc_parsed = False

    # Extract any embedded images from word/media/
    try:
        with zipfile.ZipFile(docx_path, 'r') as zf:
            media_files = [m for m in zf.namelist() if m.startswith('word/media/') and not m.endswith('/')]
            for mf in media_files:
                mext = os.path.splitext(mf)[1].lower()
                if mext in ('.png', '.jpg', '.jpeg', '.webp'):
                    tmp_img = os.path.join(os.path.dirname(output_pdf_path) or '.', f"docx_img_{uuid.uuid4().hex[:8]}{mext}")
                    with zf.open(mf) as src, open(tmp_img, 'wb') as dst:
                        dst.write(src.read())
                    temp_extracted_images.append(tmp_img)
                    if Image is not None:
                        try:
                            with Image.open(tmp_img) as pim:
                                pw, ph = pim.size
                                max_w = 515
                                max_h = 600
                                aspect = pw / ph if ph > 0 else 1.0
                                if pw > max_w:
                                    pw = max_w
                                    ph = pw / aspect
                                if ph > max_h:
                                    ph = max_h
                                    pw = ph * aspect
                                story.append(RLImage(tmp_img, width=pw, height=ph))
                                story.append(Spacer(1, 8))
                        except Exception:
                            pass
    except Exception:
        pass

    # Fallback to pure XML text if docx parsing didn't produce printable elements
    if not doc_parsed or not story:
        fallback_text = parse_docx_xml_fallback(docx_path)
        for line in fallback_text.splitlines():
            line_s = line.strip()
            if not line_s:
                story.append(Spacer(1, 6))
                continue
            if ' | ' in line_s:
                cells = [Paragraph(html.escape(c.strip()), table_cell_style) for c in line_s.split(' | ')]
                tbl = Table([cells])
                tbl.setStyle(TableStyle([
                    ('GRID', (0,0), (-1,-1), 0.5, colors.HexColor('#cbd5e1')),
                    ('VALIGN', (0,0), (-1,-1), 'TOP'),
                    ('TOPPADDING', (0,0), (-1,-1), 4),
                    ('BOTTOMPADDING', (0,0), (-1,-1), 4),
                ]))
                story.append(tbl)
            else:
                story.append(Paragraph(html.escape(line_s), body_style))
            story.append(Spacer(1, 4))

    if not story:
        story.append(Paragraph("Official Academic Certificate / Record", title_style))
        story.append(Spacer(1, 10))
        story.append(Paragraph("This document has been ingested into the SecureFaculty Institutional Vault.", body_style))

    try:
        doc_pdf = SimpleDocTemplate(
            output_pdf_path,
            pagesize=A4,
            leftMargin=40,
            rightMargin=40,
            topMargin=40,
            bottomMargin=40
        )
        doc_pdf.build(story)
        return os.path.exists(output_pdf_path) and os.path.getsize(output_pdf_path) > 0
    except Exception as e:
        sys.stderr.write(f"PDF build error: {e}\n")
        return False
    finally:
        for tmp_img in temp_extracted_images:
            if os.path.exists(tmp_img):
                try:
                    os.remove(tmp_img)
                except Exception:
                    pass


def convert_image_to_pdf(image_path, output_pdf_path):
    """Convert single image (JPG, PNG, WEBP) to clean, locked PDF format."""
    if Image is None or not os.path.exists(image_path):
        return False
    try:
        with Image.open(image_path) as img:
            if img.mode in ("RGBA", "LA") or (img.mode == "P" and "transparency" in img.info):
                bg = Image.new("RGB", img.size, (255, 255, 255))
                if img.mode != "RGBA":
                    img = img.convert("RGBA")
                bg.paste(img, mask=img.split()[3])
                conv_img = bg
            elif img.mode != "RGB":
                conv_img = img.convert("RGB")
            else:
                conv_img = img

            conv_img.save(output_pdf_path, "PDF", resolution=100.0)
            return os.path.exists(output_pdf_path) and os.path.getsize(output_pdf_path) > 0
    except Exception as e:
        sys.stderr.write(f"Image to PDF conversion error: {e}\n")
        return False


def convert_file_to_pdf(input_path, output_pdf_path):
    """Universal converter: ensures any supported document is converted to PDF."""
    if not os.path.exists(input_path):
        return False
    ext = os.path.splitext(input_path)[1].lower()
    if ext == '.pdf':
        if os.path.abspath(input_path) != os.path.abspath(output_pdf_path):
            import shutil
            shutil.copy2(input_path, output_pdf_path)
        return True
    elif ext == '.docx':
        return convert_docx_to_pdf(input_path, output_pdf_path)
    elif ext in ('.xlsx', '.xls'):
        return convert_excel_to_pdf(input_path, output_pdf_path)
    elif ext in ('.jpg', '.jpeg', '.png', '.webp'):
        return convert_image_to_pdf(input_path, output_pdf_path)
    return False


def call_tesseract_ocr(image_path):
    """100% On-Premise Local OCR using Tesseract (no external cloud API)."""
    import shutil
    try:
        import pytesseract
        from PIL import Image, ImageOps
    except ImportError as e:
        return None, f"pytesseract/Pillow not installed: {e}"

    tess_cmd = shutil.which("tesseract")
    if not tess_cmd and sys.platform.startswith("win"):
        for candidate in (
            r"C:\Program Files\Tesseract-OCR\tesseract.exe",
            r"C:\Program Files (x86)\Tesseract-OCR\tesseract.exe",
        ):
            if os.path.exists(candidate):
                tess_cmd = candidate
                break
    if tess_cmd:
        pytesseract.pytesseract.tesseract_cmd = tess_cmd

    try:
        with Image.open(image_path) as im:
            gray = ImageOps.grayscale(im)
            enhanced = ImageOps.autocontrast(gray)
            text = pytesseract.image_to_string(enhanced, lang="eng")
        return (text or "").strip(), None
    except Exception as e:
        return None, f"Tesseract OCR error: {e}"


def call_ocr_space_api(image_path, api_key="helloworld"):
    """Deprecated alias kept for compatibility; routes strictly to local Tesseract OCR."""
    return call_tesseract_ocr(image_path)


def check_image_blur(image_path, threshold=160.0):
    """
    Evaluates image edge variance to detect blurred or out-of-focus documents.
    Calibrated threshold: 160.0 variance avoids false positives on typical high-resolution
    scanned documents with wide margins while catching genuine camera defocus or motion blur.
    Fault-tolerant: Wrapped in try/catch to guarantee execution never crashes.
    """
    try:
        if Image is None or not os.path.exists(image_path):
            return {"is_blur": False, "variance": 1000.0, "message": "PIL not available or file not found"}

        from PIL import ImageFilter, ImageStat
        with Image.open(image_path) as im:
            gray = im.convert('L')
            edges = gray.filter(ImageFilter.FIND_EDGES)
            w, h = edges.size
            if w > 10 and h > 10:
                edges = edges.crop((4, 4, w - 4, h - 4))
            stat = ImageStat.Stat(edges)
            variance = float(stat.var[0]) if stat.var else 1000.0

            # Certificates with blurry text or motion blur exhibit low edge variance (< 160)
            is_blur = variance < threshold
            return {
                "is_blur": is_blur,
                "variance": round(variance, 2),
                "message": "Blur detected in document image" if is_blur else "Image sharpness verified"
            }
    except Exception as e:
        return {"is_blur": False, "variance": 0.0, "error": str(e), "message": "Blur check safely bypassed"}


def compute_dynamic_confidence(ext, raw_text, title, issuer, date_issued, category, blur_info=None, ocr_used=False):
    """
    Empirically calculates OCR and metadata extraction accuracy percentage based on:
    - Text volume and density
    - Structural certificate entity recognition (Title, Issuer, Date, Category)
    - Image sharpness & edge definition (penalized if blur detected)
    Clamping strictly enforced between 0.35 and 0.992.
    """
    text_len = len(raw_text.strip())

    if ext == '.docx':
        base = 0.60
    elif ext == '.pdf':
        base = 0.50 if ocr_used else 0.60
    else:
        base = 0.45

    bonus = 0.0
    if text_len >= 120:
        bonus += 0.10
    elif text_len >= 40:
        bonus += 0.05

    # Filter out fallback titles to prevent unearned phantom bonuses
    fallback_titles = ('academic document / certificate', 'untitled document', 'untitled', 'extracted certificate')
    if title and len(title) > 6 and not any(fb in title.lower() for fb in fallback_titles):
        bonus += 0.12

    # Date entity: strict ISO YYYY-MM-DD
    if date_issued and re.match(r'^\d{4}-\d{2}-\d{2}$', date_issued):
        bonus += 0.12

    # Filter out fallback issuers
    fallback_issuers = ('cici department / sponsoring agency', 'not specified', 'unknown')
    if issuer and len(issuer) > 4 and not any(fb in issuer.lower() for fb in fallback_issuers):
        bonus += 0.08

    # Category entity: genuine academic classification
    if category and category not in ('Other / Uncategorized', 'General'):
        bonus += 0.05

    penalty = 0.0
    if blur_info and blur_info.get("is_blur"):
        penalty = 0.25

    total = base + bonus - penalty
    return round(max(0.35, min(0.992, total)), 4)


def process_document(file_path, api_key="helloworld"):
    if not os.path.exists(file_path):
        return {"status": "error", "message": f"File not found: {file_path}"}

    ext = os.path.splitext(file_path)[1].lower()
    raw_text = ""
    ocr_used = False
    quota_consumed = 0
    optimized_path = file_path

    # Branch 1: Word Document (.docx)
    if ext == '.docx':
        if docx is not None:
            try:
                doc = docx.Document(file_path)
                full_text = []
                for p in doc.paragraphs:
                    if p.text.strip():
                        full_text.append(p.text.strip())
                for table in doc.tables:
                    for row in table.rows:
                        seen_cells = set()
                        row_text = []
                        for cell in row.cells:
                            if cell not in seen_cells:
                                seen_cells.add(cell)
                                ct = cell.text.strip()
                                if ct:
                                    row_text.append(ct)
                        if row_text:
                            full_text.append(" | ".join(row_text))
                raw_text = "\n".join(full_text)
            except Exception:
                raw_text = ""

        # Pure Python fallback using zipfile + xml.etree (Zero third-party dependency)
        if not raw_text.strip():
            raw_text = parse_docx_xml_fallback(file_path)

        if not raw_text.strip():
            raw_text = os.path.basename(file_path).replace("_", " ").replace("-", " ")

    # Branch 1b: Excel Spreadsheet (.xlsx, .xls)
    elif ext in ('.xlsx', '.xls'):
        try:
            import openpyxl
            wb = openpyxl.load_workbook(file_path, data_only=True, read_only=True)
            sheet_lines = []
            for sheet in wb.worksheets:
                for row in sheet.iter_rows(values_only=True):
                    vals = [str(v).strip() for v in row if v is not None and str(v).strip()]
                    if vals:
                        sheet_lines.append(" | ".join(vals))
            wb.close()
            raw_text = "\n".join(sheet_lines)
        except Exception:
            raw_text = ""

        if not raw_text.strip() and ext == '.xlsx':
            raw_text = parse_xlsx_xml_fallback(file_path)

        if not raw_text.strip():
            raw_text = os.path.basename(file_path).replace("_", " ").replace("-", " ")

    # Branch 2: PDF Document (.pdf)
    elif ext == '.pdf':
        if pypdf is not None:
            try:
                reader = pypdf.PdfReader(file_path)
                pdf_text = []
                for i, page in enumerate(reader.pages):
                    t = page.extract_text()
                    if t and t.strip():
                        pdf_text.append(t.strip())
                if pdf_text:
                    raw_text = "\n".join(pdf_text)
                else:
                    # Scanned PDF without text layer: render via PyMuPDF and run local Tesseract OCR
                    rendered_ocr = False
                    try:
                        import fitz
                        doc = fitz.open(file_path)
                        page_texts = []
                        for pno in range(min(3, len(doc))):
                            pix = doc[pno].get_pixmap(dpi=200)
                            tmp_png = os.path.splitext(file_path)[0] + f"_p{pno+1}.png"
                            try:
                                pix.save(tmp_png)
                                ocr_text, _ = call_tesseract_ocr(tmp_png)
                                if ocr_text:
                                    page_texts.append(ocr_text)
                            finally:
                                if os.path.exists(tmp_png):
                                    try:
                                        os.remove(tmp_png)
                                    except Exception:
                                        pass
                        doc.close()
                        if page_texts:
                            raw_text = "\n".join(page_texts)
                            ocr_used = True
                            rendered_ocr = True
                    except Exception:
                        pass

                    if not rendered_ocr and len(reader.pages) > 0 and len(reader.pages[0].images) > 0:
                        best_img = max(reader.pages[0].images, key=lambda im: len(im.data))
                        img_path = os.path.splitext(file_path)[0] + "_page1.png"
                        try:
                            with open(img_path, "wb") as fp:
                                fp.write(best_img.data)
                            opt_path = optimize_image(img_path)
                            ocr_text, err = call_tesseract_ocr(opt_path)
                            if ocr_text:
                                raw_text = ocr_text
                                ocr_used = True
                            if opt_path != img_path and os.path.exists(opt_path):
                                try:
                                    os.remove(opt_path)
                                except Exception:
                                    pass
                        finally:
                            if os.path.exists(img_path):
                                try:
                                    os.remove(img_path)
                                except Exception:
                                    pass
                    if not raw_text:
                        return {
                            "status": "error",
                            "message": "Tesseract OCR is not installed on this server. Please install Tesseract OCR to process scanned PDFs."
                        }
            except Exception as e:
                return {"status": "error", "message": f"PDF parsing failed: {e}"}
        else:
            return {"status": "error", "message": "pypdf not installed"}

    # Branch 3: Image (.jpg, .jpeg, .png)
    elif ext in ('.jpg', '.jpeg', '.png'):
        optimized_path = optimize_image(file_path)
        ocr_text, err = call_tesseract_ocr(optimized_path)
        if optimized_path != file_path and os.path.exists(optimized_path):
            try:
                os.remove(optimized_path)
            except Exception:
                pass
        if ocr_text:
            raw_text = ocr_text
            ocr_used = True
        elif err:
            return {
                "status": "error",
                "message": "Tesseract OCR is required to scan images. Please install Tesseract OCR first."
            }

    # If raw_text is still empty
    if not raw_text.strip():
        raw_text = os.path.basename(file_path).replace("_", " ").replace("-", " ")

    # Parse metadata from raw text
    lines = [l.strip() for l in raw_text.splitlines() if l.strip()]
    title = extract_title(raw_text, lines)
    issuer = extract_issuer(raw_text, lines)
    date_issued = extract_dates(raw_text)
    category = infer_category(raw_text, title)

    blur_info = None
    if ext in ('.jpg', '.jpeg', '.png'):
        blur_info = check_image_blur(file_path)

    confidence = compute_dynamic_confidence(ext, raw_text, title, issuer, date_issued, category, blur_info, ocr_used=ocr_used)
    confidence_pct = f"{round(confidence * 100, 1)}%"

    converted_pdf = None
    target_file_type = "pdf"
    is_converted = False

    if ext == '.pdf':
        converted_pdf = os.path.basename(file_path)
    else:
        out_pdf = os.path.splitext(file_path)[0] + "_converted.pdf"
        if convert_file_to_pdf(file_path, out_pdf):
            converted_pdf = os.path.basename(out_pdf)
            is_converted = True
        else:
            converted_pdf = os.path.basename(file_path)
            target_file_type = ext.lstrip('.')

    return {
        "status": "success",
        "file_type": ext.lstrip('.'),
        "target_file_type": target_file_type,
        "converted_pdf": converted_pdf,
        "is_converted": is_converted,
        "file_size": os.path.getsize(file_path),
        "optimized_file_path": optimized_path,
        "metadata": {
            "title": title,
            "issuer": issuer,
            "date_issued": date_issued,
            "category": category,
            "confidence": confidence,
            "confidence_percent": confidence_pct,
            "blur_detected": blur_info["is_blur"] if blur_info else False,
            "blur_warning": ("Document appears blurry or out of focus (sharpness variance: " + str(blur_info["variance"]) + "). Please review extracted metadata.") if blur_info and blur_info.get("is_blur") else None
        },
        "raw_text": raw_text[:2000], # Keep top 2000 chars for database search indexing
        "ocr_used": ocr_used,
        "quota_consumed": quota_consumed
    }


def main():
    parser = argparse.ArgumentParser(description="SecureFaculty Conversion Gate & OCR Engine")
    parser.add_argument("--file", help="Path to input document")
    parser.add_argument("--images", nargs="+", help="List of image files to compile into multi-page PDF")
    parser.add_argument("--zip", help="Path to input ZIP archive of certificates")
    parser.add_argument("--outdir", help="Directory where files will be unpacked and staged")
    parser.add_argument("--apikey", default="helloworld", help="OCR.space API key")
    parser.add_argument("--convert-to-pdf", help="Directly convert any input file (docx/image/pdf) to PDF")
    parser.add_argument("--render-preview", help="Render PDF pages to PNGs for view-only preview")
    parser.add_argument("--out", help="Output path for PDF conversion or PNG preview directory")
    args = parser.parse_args()

    if args.render_preview:
        if not os.path.exists(args.render_preview):
            print(json.dumps({"status": "error", "message": "PDF file not found"}))
            return
        out_dir = args.out or os.path.dirname(os.path.abspath(args.render_preview))
        os.makedirs(out_dir, exist_ok=True)
        try:
            import fitz
            doc = fitz.open(args.render_preview)
            pages = []
            for idx in range(min(10, len(doc))):
                pix = doc[idx].get_pixmap(dpi=150)
                out_png = os.path.join(out_dir, f"page_{idx + 1}.png")
                pix.save(out_png)
                pages.append(os.path.basename(out_png))
            doc.close()
            print(json.dumps({"status": "success", "pages": pages}))
        except Exception as e:
            print(json.dumps({"status": "error", "message": str(e)}))
        return

    if args.convert_to_pdf:
        if not os.path.exists(args.convert_to_pdf):
            print(json.dumps({"status": "error", "message": f"File not found: {args.convert_to_pdf}"}))
            return
        out_path = args.out or (os.path.splitext(args.convert_to_pdf)[0] + "_converted.pdf")
        ok = convert_file_to_pdf(args.convert_to_pdf, out_path)
        if ok and os.path.exists(out_path):
            print(json.dumps({"status": "success", "pdf": out_path}))
        else:
            print(json.dumps({"status": "error", "message": "Failed to convert document to PDF"}))
        return

    if args.zip:
        if not os.path.exists(args.zip):
            print(json.dumps({"status": "error", "message": "ZIP file not found"}))
            return
        if not zipfile.is_zipfile(args.zip):
            print(json.dumps({"status": "error", "message": "Corrupted or invalid ZIP archive"}))
            return

        outdir = args.outdir or os.path.dirname(args.zip)
        batch_id = str(uuid.uuid4())
        valid_extensions = ('.pdf', '.docx', '.png', '.jpg', '.jpeg')
        items = []

        try:
            with zipfile.ZipFile(args.zip, 'r') as zf:
                infolist = zf.infolist()
                filtered = [
                    info for info in infolist
                    if not info.is_dir()
                    and not info.filename.startswith('__MACOSX')
                    and not os.path.basename(info.filename).startswith('.')
                    and os.path.splitext(info.filename)[1].lower() in valid_extensions
                ]

                if len(filtered) == 0:
                    print(json.dumps({"status": "error", "message": "No valid certificate files (PDF, DOCX, JPG, PNG) found in ZIP archive"}))
                    return

                target_files = filtered[:50]
                total = len(target_files)

                for idx, member in enumerate(target_files):
                    orig_base = os.path.basename(member.filename)
                    safe_base = re.sub(r'[^a-zA-Z0-9._\-]', '_', orig_base)
                    safe_temp_name = f"{uuid.uuid4().hex[:12]}_{safe_base}"
                    extracted_path = os.path.join(outdir, safe_temp_name)

                    try:
                        with zf.open(member) as source, open(extracted_path, "wb") as target:
                            target.write(source.read())

                        doc_res = process_document(extracted_path, args.apikey)
                        if doc_res.get("converted_pdf") and doc_res["converted_pdf"] != safe_temp_name:
                            doc_res["temp_filename"] = doc_res["converted_pdf"]
                            doc_res["original_name"] = os.path.splitext(orig_base)[0] + ".pdf"
                            doc_res["file_type"] = "pdf"
                            if os.path.exists(extracted_path):
                                try:
                                    os.remove(extracted_path)
                                except Exception:
                                    pass
                        else:
                            doc_res["temp_filename"] = safe_temp_name
                            doc_res["original_name"] = orig_base
                        items.append(doc_res)
                    except Exception as ex:
                        items.append({
                            "status": "error",
                            "temp_filename": safe_temp_name,
                            "original_name": orig_base,
                            "message": str(ex)
                        })

                success_count = sum(1 for it in items if it.get("status") in ("success", "partial_success"))
                failed_count = total - success_count

                print(json.dumps({
                    "status": "success",
                    "batch_uuid": batch_id,
                    "total_files": total,
                    "success_files": success_count,
                    "failed_files": failed_count,
                    "items": items
                }))
                return
        except Exception as e:
            print(json.dumps({"status": "error", "message": f"ZIP processing error: {e}"}))
            return

    if args.images and len(args.images) > 0:
        if Image is None:
            print(json.dumps({"status": "error", "message": "Pillow (PIL) not installed"}))
            return
        imgs = []
        try:
            for p in args.images:
                with Image.open(p) as opened:
                    imgs.append(opened.convert("RGB"))
            output_pdf = os.path.splitext(args.images[0])[0] + "_compiled.pdf"
            imgs[0].save(output_pdf, "PDF", save_all=True, append_images=imgs[1:], resolution=100.0)

            # Process the newly compiled PDF through our standard pipeline
            result = process_document(output_pdf, args.apikey)
            result["compiled_pdf"] = os.path.basename(output_pdf)
            result["page_count"] = len(imgs)
            print(json.dumps(result))
            return
        except Exception as e:
            print(json.dumps({"status": "error", "message": f"Multi-image compilation failed: {e}"}))
            return
        finally:
            for im in imgs:
                try:
                    im.close()
                except Exception:
                    pass

    if args.file:
        result = process_document(args.file, args.apikey)
        print(json.dumps(result))
        return

    print(json.dumps({"status": "error", "message": "No input file or images specified"}))


if __name__ == '__main__':
    main()
