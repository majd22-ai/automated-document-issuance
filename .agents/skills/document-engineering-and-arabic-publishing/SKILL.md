---
name: document-engineering-and-arabic-publishing
description: Generates polished Arabic and bilingual Word (.docx), PDF, Excel (.xlsx), PowerPoint (.pptx) documents and Mermaid diagrams with proper RTL layout, reshaping, and bidi handling. Use when exporting reports, spreadsheets, decks, or printable Arabic PDFs.
---

# Document Engineering & Arabic Publishing

## Arabic Text Shaping (PDF with ReportLab)
Always reshape and reorder Arabic text before drawing in ReportLab:
```python
import arabic_reshaper
from bidi.algorithm import get_display

def ar(text: str) -> str:
    return get_display(arabic_reshaper.reshape(text))
```
- Register a Unicode Arabic TTF font (e.g., Amiri, Cairo, DejaVu Sans) with `pdfmetrics.registerFont(TTFont(...))`.
- Right-align paragraphs (`TA_RIGHT`) and preserve LTR islands (`dir="ltr"`) for numbers, URLs, and code.

## Office Deliverables
- **Word (`python-docx`):** Set paragraph/section RTL XML (`w:bidi`, `w:rtl`), use consistent Heading styles, clean tables with repeating headers, and page numbers in footers.
- **Excel (`openpyxl` / `xlsxwriter`):** Set `ws.views.sheetView[0].rightToLeft = True`, freeze header rows, auto-fit column widths with padding, apply explicit number/currency formats, and use Excel formulas instead of hardcoded totals.
- **PowerPoint (`python-pptx`):** Widescreen `16:9`, 1 main idea per slide, high-contrast typography, clean visual hierarchy, and concise bullet points.
- **Diagrams (`Mermaid`):** Use supported types (`flowchart`, `sequenceDiagram`, `stateDiagram-v2`, `classDiagram`, `erDiagram`), quoting node labels with parentheses/brackets.
