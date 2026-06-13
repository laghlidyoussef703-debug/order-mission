import pdfplumber
import sys

for name in sys.argv[1:]:
    with pdfplumber.open(name) as pdf:
        page = pdf.pages[0]
        print(f'{name}: chars={len(page.chars)} words={len(page.extract_words())}')
        for c in page.chars[:5]:
            print(f'  char={c["text"]} x={c["x0"]:.1f} y={c["top"]:.1f}')
        # Check for any rectangles or curves
        print(f'  rects={len(page.rects)} curves={len(page.curves)}')
