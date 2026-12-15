#!/usr/bin/env python3
"""
Generate the ThesisHub final defense deck (docs/Final_Presentation.pptx).

A 15-slide, 16:9 presentation aligned with the ITPE 130 final project rubric.
Each slide carries its own speaker notes with talking points, demo cues and
code references. Screenshots for the walkthrough slide are picked up from
scripts/presentation_assets/ when present; otherwise that slide falls back to
text placeholders.

Usage:
    python scripts/generate_presentation.py
"""

from __future__ import annotations

from pathlib import Path

from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_CONNECTOR, MSO_SHAPE
from pptx.enum.text import MSO_ANCHOR, PP_ALIGN
from pptx.oxml.ns import qn
from pptx.util import Inches, Pt

PROJECT_ROOT = Path(__file__).resolve().parent.parent
OUTPUT_PATH = PROJECT_ROOT / "docs" / "Final_Presentation.pptx"
ASSETS_DIR = Path(__file__).resolve().parent / "presentation_assets"

# --------------------------------------------------------------------------
# Brand palette and typography (shared with the app and the generated docs)
# --------------------------------------------------------------------------
NAVY = RGBColor(0x07, 0x3C, 0x73)
AZURE = RGBColor(0x0B, 0x74, 0xD1)
AZURE_SOFT = RGBColor(0x7C, 0xC0, 0xF2)
PALE = RGBColor(0xB9, 0xC9, 0xDB)
WHITE = RGBColor(0xFF, 0xFF, 0xFF)
BG = RGBColor(0xF5, 0xF7, 0xFB)
INK = RGBColor(0x16, 0x20, 0x2B)
INK_MUTED = RGBColor(0x55, 0x5D, 0x6B)
INK_LIGHT = RGBColor(0x7C, 0x87, 0x94)
RULE = RGBColor(0xD7, 0xDF, 0xE8)
TINT = RGBColor(0xEA, 0xF2, 0xFB)

FONT_SANS = "IBM Plex Sans"
FONT_MONO = "IBM Plex Mono"

SLIDE_W = 13.333
SLIDE_H = 7.5
MARGIN = 0.7
CONTENT_W = SLIDE_W - 2 * MARGIN  # 11.933
TOTAL_SLIDES = 15


# --------------------------------------------------------------------------
# Shapes and text helpers
# --------------------------------------------------------------------------
def set_bg(slide, color: RGBColor) -> None:
    fill = slide.background.fill
    fill.solid()
    fill.fore_color.rgb = color


def strip_style(shape):
    """Drop the theme style reference so fill/line are exactly what we set.

    python-pptx autoshapes carry a <p:style> with an effectRef; some renderers
    (LibreOffice, Google Slides) still draw the theme shadow from it even when
    the shape has an empty effectLst. Removing the reference keeps the deck
    flat and identical in every viewer.
    """
    style = shape._element.find(qn("p:style"))
    if style is not None:
        shape._element.remove(style)
    return shape


def add_rect(slide, x, y, w, h, fill=None, line=None, radius=None, shape_type=None):
    if shape_type is None:
        shape_type = MSO_SHAPE.ROUNDED_RECTANGLE if radius else MSO_SHAPE.RECTANGLE
    shp = strip_style(slide.shapes.add_shape(shape_type, Inches(x), Inches(y), Inches(w), Inches(h)))
    if fill is None:
        shp.fill.background()
    else:
        shp.fill.solid()
        shp.fill.fore_color.rgb = fill
    if line is None:
        shp.line.fill.background()
    else:
        shp.line.color.rgb = line
        shp.line.width = Pt(1)
    if radius is not None and shape_type == MSO_SHAPE.ROUNDED_RECTANGLE:
        try:
            shp.adjustments[0] = radius
        except Exception:
            pass
    shp.shadow.inherit = False
    return shp


def add_text(
    slide,
    x,
    y,
    w,
    h,
    text,
    size=12.5,
    color=INK,
    bold=False,
    italic=False,
    font=FONT_SANS,
    align=PP_ALIGN.LEFT,
    anchor=MSO_ANCHOR.TOP,
    line_spacing=None,
):
    tb = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    tf = tb.text_frame
    tf.word_wrap = True
    tf.margin_left = tf.margin_right = tf.margin_top = tf.margin_bottom = 0
    tf.vertical_anchor = anchor
    for i, line in enumerate(str(text).split("\n")):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.alignment = align
        if line_spacing is not None:
            p.line_spacing = line_spacing
        run = p.add_run()
        run.text = line
        run.font.size = Pt(size)
        run.font.bold = bold
        run.font.italic = italic
        run.font.color.rgb = color
        run.font.name = font
    return tb


def add_bullets(
    slide,
    x,
    y,
    w,
    h,
    items,
    size=12,
    color=INK_MUTED,
    gap=5,
    line_spacing=1.0,
):
    """Bullet list with real DrawingML bullets so wrapped lines align.

    Each item is a string or a dict with optional keys:
    t, b (bold), color, size, font, lvl (0/1), bullet (char or None),
    after (pt), ls (line spacing).
    """
    tb = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    tf = tb.text_frame
    tf.word_wrap = True
    tf.margin_left = tf.margin_right = tf.margin_top = tf.margin_bottom = 0
    tf.vertical_anchor = MSO_ANCHOR.TOP

    for i, raw in enumerate(items):
        item = {"t": raw} if isinstance(raw, str) else dict(raw)
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.space_after = Pt(item.get("after", gap))
        p.line_spacing = item.get("ls", line_spacing)
        lvl = item.get("lvl", 0)
        bullet = item.get("bullet", "•" if lvl == 0 else "–")
        pPr = p._p.get_or_add_pPr()
        if bullet is None:
            marL = item.get("marL", 0.0)
            pPr.set("marL", str(int(Inches(marL))))
            pPr.set("indent", "0")
            pPr.append(pPr.makeelement(qn("a:buNone"), {}))
        else:
            if lvl == 0:
                marL, indent = 0.23, -0.23
            else:
                marL, indent = 0.66, -0.21
            pPr.set("marL", str(int(Inches(marL))))
            pPr.set("indent", str(int(Inches(indent))))
            pPr.append(pPr.makeelement(qn("a:buFont"), {"typeface": "Arial"}))
            pPr.append(pPr.makeelement(qn("a:buChar"), {"char": bullet}))
        run = p.add_run()
        run.text = item["t"]
        run.font.size = Pt(item.get("size", size))
        run.font.bold = item.get("b", False)
        run.font.color.rgb = item.get("color", color)
        run.font.name = item.get("font", FONT_SANS)
    return tb


def add_pill(
    slide,
    x,
    y,
    w,
    h,
    text,
    fill=NAVY,
    color=WHITE,
    size=9.0,
    bold=True,
    font=FONT_SANS,
    line=None,
):
    shp = add_rect(slide, x, y, w, h, fill=fill, line=line, radius=0.5)
    tf = shp.text_frame
    tf.word_wrap = False
    tf.margin_left = tf.margin_right = tf.margin_top = tf.margin_bottom = 0
    tf.vertical_anchor = MSO_ANCHOR.MIDDLE
    p = tf.paragraphs[0]
    p.alignment = PP_ALIGN.CENTER
    run = p.add_run()
    run.text = text
    run.font.size = Pt(size)
    run.font.bold = bold
    run.font.color.rgb = color
    run.font.name = font
    return shp


def add_arrow(slide, x1, y1, x2, y2, color=AZURE, width=1.75, head=True):
    conn = strip_style(
        slide.shapes.add_connector(
            MSO_CONNECTOR.STRAIGHT, Inches(x1), Inches(y1), Inches(x2), Inches(y2)
        )
    )
    conn.line.color.rgb = color
    conn.line.width = Pt(width)
    if head:
        ln = conn.line._get_or_add_ln()
        ln.append(ln.makeelement(qn("a:tailEnd"), {"type": "triangle", "w": "med", "len": "med"}))
    return conn


def add_header(prs, kicker, title, subtitle=None, title_size=27):
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    set_bg(slide, WHITE)
    add_rect(slide, 0, 0, SLIDE_W, 0.07, NAVY)
    add_text(slide, MARGIN, 0.34, CONTENT_W, 0.25, kicker.upper(), size=9.5, bold=True, color=AZURE)
    add_text(slide, MARGIN, 0.6, CONTENT_W, 0.55, title, size=title_size, bold=True, color=NAVY)
    if subtitle:
        add_text(slide, MARGIN, 1.16, CONTENT_W, 0.33, subtitle, size=12, color=INK_MUTED)
    return slide


def add_footer(slide, number):
    add_rect(slide, MARGIN, 7.07, CONTENT_W, 0.012, RULE)
    add_text(
        slide,
        MARGIN,
        7.14,
        9.0,
        0.22,
        "ThesisHub · ITPE 130 Final Project · College of Computer Studies",
        size=8.5,
        color=INK_LIGHT,
    )
    add_text(
        slide,
        MARGIN + CONTENT_W - 1.3,
        7.14,
        1.3,
        0.22,
        f"{number} / {TOTAL_SLIDES}",
        size=8.5,
        color=INK_LIGHT,
        align=PP_ALIGN.RIGHT,
    )


def set_notes(slide, text):
    slide.notes_slide.notes_text_frame.text = text


prs = Presentation()
prs.slide_width = Inches(SLIDE_W)
prs.slide_height = Inches(SLIDE_H)

# ==========================================================================
# SLIDE 1 — Title
# ==========================================================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
set_bg(slide, NAVY)
add_rect(slide, 0, 0, SLIDE_W, 0.12, AZURE)
add_text(slide, 1.0, 1.5, 11.333, 0.3, "ITPE 130 · FINAL PROJECT PRESENTATION", size=11.5, bold=True, color=AZURE_SOFT, align=PP_ALIGN.CENTER)
add_text(slide, 1.0, 2.0, 11.333, 1.05, "ThesisHub", size=60, bold=True, color=WHITE, align=PP_ALIGN.CENTER)
add_text(slide, 1.0, 3.22, 11.333, 0.5, "Capstone Title Vetting & Adviser Load Balancing", size=23, color=PALE, align=PP_ALIGN.CENTER)
add_rect(slide, SLIDE_W / 2 - 0.6, 4.02, 1.2, 0.03, AZURE_SOFT)
add_text(slide, 1.0, 4.28, 11.333, 0.4, "Every title checked against the archive before it reaches the panel.", size=14.5, italic=True, color=AZURE_SOFT, align=PP_ALIGN.CENTER)
add_text(slide, 1.0, 5.9, 11.333, 0.3, "College of Computer Studies · BS Information Technology", size=12.5, color=PALE, align=PP_ALIGN.CENTER)
add_text(slide, 1.0, 6.28, 11.333, 0.3, "Strategy · State Machine · Sanctum API · MySQL 8.0", size=10.5, color=AZURE_SOFT, align=PP_ALIGN.CENTER)
set_notes(
    slide,
    "Good [morning/afternoon]. We are [Team Name], and this is ThesisHub — a capstone title vetting and adviser load balancing system for the College of Computer Studies.\n\n"
    "One line to remember: a title should survive the comparison before it reaches a panel.\n\n"
    "Roadmap (about 25 minutes): the problem, two design patterns (Strategy and State), the REST API and its security, "
    "authentication with sessions and cookies, the PHP/JavaScript split, and a live end-to-end walkthrough. We will finish with questions.\n\n"
    "Deck timing: Parts 1–4 carry the most rubric weight; the demo near the end is the strongest evidence. "
    "Full spoken script and Q&A bank: docs/RUBRIC_PRESENTATION_SCRIPT.md.",
)

# ==========================================================================
# SLIDE 2 — The problem
# ==========================================================================
slide = add_header(
    prs,
    "01 · Project relevance",
    "Manual vetting does not scale",
    "Four pain points the system was built to remove.",
)
card_w = (CONTENT_W - 0.28) / 2
problem_cards = [
    (
        "Duplicate titles slip through",
        "Students unknowingly replicate past work — manual archive checks miss near-matches with older titles.",
    ),
    (
        "Adviser load is uneven",
        "Chairs lack a live view of who is already carrying groups and in which track, so assignments become guesswork.",
    ),
    (
        "Decisions lose context",
        "Approvals live in chat threads and paper trails; evidence is not attached to the people who made the decision.",
    ),
    (
        "Vetting does not scale",
        "Every new title adds to the archive and to the checking burden. Manual review cannot keep up each term.",
    ),
]
for idx, (heading, body) in enumerate(problem_cards):
    col, row = idx % 2, idx // 2
    x = MARGIN + col * (card_w + 0.28)
    y = 1.72 + row * 2.24
    add_rect(slide, x, y, card_w, 2.05, fill=WHITE, line=RULE, radius=0.07)
    add_pill(slide, x + 0.24, y + 0.25, 0.48, 0.34, f"{idx + 1:02d}", fill=TINT, color=AZURE, size=10.5)
    add_text(slide, x + 0.86, y + 0.25, card_w - 1.05, 0.35, heading, size=15, bold=True, color=NAVY)
    add_text(slide, x + 0.24, y + 0.76, card_w - 0.48, 1.1, body, size=12.3, color=INK_MUTED, line_spacing=1.08)
add_rect(slide, MARGIN, 6.26, CONTENT_W, 0.52, fill=TINT, radius=0.12)
add_text(
    slide,
    MARGIN + 0.25,
    6.26,
    CONTENT_W - 0.5,
    0.52,
    "Result: duplicate titles slip through, adviser loads are uneven, and decisions lose their context.",
    size=11.8,
    bold=True,
    color=NAVY,
    anchor=MSO_ANCHOR.MIDDLE,
)
set_notes(
    slide,
    "Part 1 — Project relevance.\n\n"
    "Manual vetting breaks down in four predictable places:\n"
    "1) Duplicate titles slip through, because checking a new title against years of archived titles by hand is slow and inconsistent.\n"
    "2) Adviser load is uneven — the chair has no live picture of who is already carrying groups, or in which track.\n"
    "3) Decisions lose context — approvals sit in chat threads and paper, with no evidence attached to the decision.\n"
    "4) The burden grows every term as the archive grows.\n\n"
    "The landing page already reports the size of the problem: aggregate counts only — no student title is ever exposed publicly. "
    "Evidence in code: app/Http/Controllers/LandingController.php, routes/web.php.",
)

# ==========================================================================
# SLIDE 3 — Three guarantees
# ==========================================================================
slide = add_header(
    prs,
    "The solution",
    "One system, three guarantees",
    "Every capstone proposal is screened, assigned, and decided with evidence attached.",
)
col_w = (CONTENT_W - 0.62) / 3
guarantees = [
    (
        "Duplicate detection",
        "Every submitted title is compared against the department archive using three interchangeable similarity strategies. "
        "At 70% or above the submission is blocked; 45–70% must be justified.",
        "app/Services/Similarity/",
    ),
    (
        "Adviser load balancing",
        "Faculty declare a maximum advisee load and tagged specializations. Chairs assign from a live view of capacity, "
        "current load and track fit — and overrides are recorded.",
        "Services + Observers",
    ),
    (
        "Accountable decisions",
        "A single state machine enforces the proposal lifecycle, attributes every decision to its actor, and writes an "
        "audit trail that survives disputes.",
        "ProposalStateMachine + audit_logs",
    ),
]
for idx, (heading, body, ref) in enumerate(guarantees):
    x = MARGIN + idx * (col_w + 0.31)
    add_rect(slide, x, 1.72, col_w, 3.62, fill=WHITE, line=RULE, radius=0.07)
    add_rect(slide, x + 0.28, 1.98, 0.56, 0.56, fill=NAVY, shape_type=MSO_SHAPE.OVAL)
    add_text(slide, x + 0.28, 1.98, 0.56, 0.56, str(idx + 1), size=18, bold=True, color=WHITE, align=PP_ALIGN.CENTER, anchor=MSO_ANCHOR.MIDDLE)
    add_text(slide, x + 0.98, 2.08, col_w - 1.18, 0.4, heading, size=16, bold=True, color=NAVY)
    add_text(slide, x + 0.28, 2.86, col_w - 0.56, 1.85, body, size=13.2, color=INK_MUTED, line_spacing=1.1)
    add_text(slide, x + 0.28, 4.9, col_w - 0.56, 0.28, ref, size=9.6, color=AZURE, font=FONT_MONO)
add_rect(slide, MARGIN, 5.66, CONTENT_W, 0.86, fill=NAVY, radius=0.1)
add_text(
    slide,
    MARGIN + 0.3,
    5.66,
    CONTENT_W - 0.6,
    0.86,
    "“A title should survive the comparison before it reaches a panel.”",
    size=17,
    italic=True,
    color=WHITE,
    anchor=MSO_ANCHOR.MIDDLE,
    align=PP_ALIGN.CENTER,
)
set_notes(
    slide,
    "The solution is three guarantees.\n\n"
    "1) Duplicate detection: every submitted title is compared against the archive with three interchangeable similarity strategies. "
    "A score at or above 70% blocks submission; between 45% and 70% the student must justify the overlap.\n"
    "2) Adviser load balancing: faculty declare a capacity (max_advisees) and tagged specializations, and the chair assigns from live capacity data. "
    "Overrides are allowed and recorded.\n"
    "3) Accountable decisions: the proposal lifecycle lives in one state machine, every decision is attributed to its actor, and an audit trail is written.\n\n"
    "Demo cue: show the landing page (/) before logging in — it exposes only aggregate counts: approved titles, faculty profiles, similarity measures.",
)

# ==========================================================================
# SLIDE 4 — Architecture & stack
# ==========================================================================
slide = add_header(
    prs,
    "System architecture",
    "Layered architecture, role-split controllers",
    "Laravel 13 on PHP 8.4, MySQL 8.0 — each layer has one job.",
)
layers = [
    ("CLIENT", "Blade templates, progressive-enhancement JS and a local Vite bundle — no external CDN."),
    ("HTTP & API", "routes/web.php for the session UI; routes/api.php for Sanctum; controllers split by role."),
    ("DOMAIN", "Services (Similarity, Proposals), Repositories, Enums, Policies, Observers, queued notifications."),
    ("DATA", "MySQL 8.0: 18 domain tables, 10 views, 4 routines, 5 triggers; database sessions, queues, cache."),
    ("EXTERNAL", "OpenAlex API: best-effort enrichment; failures are logged and never block a submission."),
]
left_w = 6.8
for i, (label, desc) in enumerate(layers):
    y = 1.72 + i * (0.86 + 0.17)
    add_rect(slide, MARGIN, y, left_w, 0.86, fill=BG, line=RULE, radius=0.09)
    add_text(slide, MARGIN + 0.24, y + 0.11, left_w - 0.48, 0.24, label, size=10.5, bold=True, color=AZURE)
    add_text(slide, MARGIN + 0.24, y + 0.37, left_w - 0.48, 0.44, desc, size=11.2, color=INK_MUTED, line_spacing=1.0)
add_rect(slide, 7.75, 1.72, 4.88, 4.98, fill=NAVY, radius=0.08)
add_text(slide, 8.05, 1.98, 4.28, 0.32, "Stack at a glance", size=15, bold=True, color=WHITE)
add_bullets(
    slide,
    8.05,
    2.52,
    4.28,
    3.3,
    [
        "PHP 8.4 · Laravel 13",
        "MySQL 8.0 · InnoDB · 3NF",
        "Laravel Sanctum — API tokens",
        "Blade + Vite — bundled assets",
        "PHPUnit · Laravel Pint · GitHub Actions",
        "Database queues + scheduler: nightly backup, audit pruning",
        "Roles: Student · Adviser · Chair · Admin",
    ],
    size=11.6,
    color=PALE,
    gap=8,
)
add_text(slide, 8.05, 6.12, 4.28, 0.3, "Same policies and state machine for web and API.", size=10.5, italic=True, color=AZURE_SOFT)
set_notes(
    slide,
    "Architecture. ThesisHub is a Laravel 13 application on PHP 8.4 and MySQL 8.0.\n\n"
    "The left side shows the layers: Blade + progressive-enhancement JS on the client; routes/web.php for the session UI and routes/api.php for Sanctum token clients; "
    "controllers are split by role (Student, Adviser, Chair, Admin, Api). Business rules live in domain services — the similarity engine and proposal state machine — "
    "backed by repositories, enums, policies and observers. MySQL stores the 18 domain tables plus views, routines and triggers, and also backs sessions, queues and cache. "
    "OpenAlex is an external, best-effort enrichment source.\n\n"
    "Right side: the stack at a glance — no external CDN, assets are bundled by Vite, tests use PHPUnit and Pint, CI runs on GitHub Actions.\n\n"
    "Code refs: routes/web.php, routes/api.php, app/Services, app/Repositories, app/Http/Controllers.",
)

# ==========================================================================
# SLIDE 5 — Strategy pattern (similarity engine)
# ==========================================================================
slide = add_header(
    prs,
    "Design pattern · Strategy",
    "Interchangeable similarity strategies",
    "The engine depends on the interface, never on a concrete algorithm.",
)
add_rect(slide, MARGIN, 1.78, 2.65, 1.45, fill=NAVY, radius=0.08)
add_text(slide, MARGIN + 0.2, 1.95, 2.25, 0.3, "SimilarityEngine", size=14.5, bold=True, color=WHITE)
add_text(slide, MARGIN + 0.2, 2.3, 2.25, 0.5, "Strategy context\nresolves a strategy at runtime", size=10, color=PALE, line_spacing=1.02)
add_text(slide, MARGIN + 0.2, 2.87, 2.25, 0.26, "no similarity arithmetic", size=9.3, color=AZURE_SOFT)
add_arrow(slide, 3.42, 2.5, 4.08, 2.5)
add_rect(slide, 4.12, 1.78, 3.35, 1.45, fill=TINT, line=AZURE, radius=0.08)
add_text(slide, 4.34, 1.94, 2.9, 0.25, "«interface»", size=9.3, bold=True, color=AZURE)
add_text(slide, 4.34, 2.16, 2.9, 0.3, "SimilarityStrategy", size=14, bold=True, color=NAVY)
add_text(slide, 4.34, 2.52, 2.95, 0.56, "+ algorithm(): SimilarityAlgorithm\n+ score(a, b): float", size=9.5, color=INK_MUTED, font=FONT_MONO, line_spacing=1.08)
add_rect(slide, 8.1, 1.78, 4.53, 1.45, fill=BG, line=RULE, radius=0.08)
add_text(slide, 8.32, 1.93, 4.1, 0.28, "Selected at runtime", size=12, bold=True, color=NAVY)
add_bullets(
    slide,
    8.32,
    2.3,
    4.1,
    0.88,
    [
        "Default from config/thesishub.php (jaccard)",
        "A per-call algorithm override is honoured",
        "Stored matches record which algorithm scored",
    ],
    size=10,
    color=INK_MUTED,
    gap=2,
)
bus_y = 3.7
bus_x1, bus_x2 = 2.585, 10.745
add_rect(slide, bus_x1, bus_y, bus_x2 - bus_x1, 0.025, AZURE)
add_arrow(slide, 5.795, 3.23, 5.795, bus_y, head=False)
for cx in (bus_x1, 6.665, bus_x2):
    add_arrow(slide, cx, bus_y, cx, 4.13)
strat_w = 3.77
strat_xs = [MARGIN, MARGIN + strat_w + 0.31, MARGIN + 2 * (strat_w + 0.31)]
strategies = [
    ("JaccardStrategy", "DEFAULT", "Distinct-word overlap: shared words ÷ total distinct words. The default — simple to explain; ignores repetition."),
    ("TrigramStrategy", None, "Overlapping three-letter fragments. Tolerates spelling variants and partial-word overlap."),
    ("KeywordOverlapStrategy", None, "Weighted Jaccard over term frequencies. Repeated subject words count more."),
]
for idx, (name, tag, body) in enumerate(strategies):
    x = strat_xs[idx]
    y = 4.15
    add_rect(slide, x, y, strat_w, 1.63, fill=WHITE, line=RULE, radius=0.08)
    add_text(slide, x + 0.2, y + 0.16, strat_w - 0.4, 0.28, name, size=12.2, bold=True, color=NAVY, font=FONT_MONO)
    if tag:
        add_pill(slide, x + strat_w - 1.12, y + 0.16, 0.92, 0.26, tag, fill=TINT, color=AZURE, size=7.8)
    add_text(slide, x + 0.2, y + 0.58, strat_w - 0.4, 0.95, body, size=10.9, color=INK_MUTED, line_spacing=1.06)
verdicts = [
    ("≥ 70% · Block", "submission refused; score still persisted"),
    ("45–70% · Warn", "student sees matches; abstract must justify"),
    ("< 45% · Clear", "proceeds to submission"),
]
for idx, (heading, body) in enumerate(verdicts):
    x = strat_xs[idx]
    add_rect(slide, x, 5.98, strat_w, 0.76, fill=BG, line=RULE, radius=0.1)
    add_text(slide, x + 0.2, 6.06, strat_w - 0.4, 0.26, heading, size=11.3, bold=True, color=NAVY)
    add_text(slide, x + 0.2, 6.34, strat_w - 0.4, 0.26, body, size=10.0, color=INK_MUTED)
set_notes(
    slide,
    "Design pattern 1 — Strategy.\n\n"
    "The SimilarityStrategy interface declares two methods: algorithm() and score(). Three concrete strategies implement it: "
    "JaccardStrategy (distinct-word overlap, the default), TrigramStrategy (three-letter fragments for spelling variants) and "
    "KeywordOverlapStrategy (weighted Jaccard over term frequencies). SimilarityEngine is the context: it resolves the configured strategy at runtime, "
    "turns titles into TitleDocuments, compares against archive candidates and does no similarity arithmetic itself.\n\n"
    "Adding a fourth algorithm means adding a strategy class and an enum case — the engine does not change. Thresholds are policy, not constants: "
    "config/thesishub.php sets block_threshold 0.70 and warn_threshold 0.45.\n\n"
    "Demo cue: type a title in the student workspace (/my/proposal) and watch the stored matches panel update.\n"
    "Code: app/Services/Similarity/SimilarityStrategy.php, JaccardStrategy.php, TrigramStrategy.php, KeywordOverlapStrategy.php, SimilarityEngine.php, app/Enums/SimilarityAlgorithm.php.",
)

# ==========================================================================
# SLIDE 6 — State pattern (proposal lifecycle)
# ==========================================================================
slide = add_header(
    prs,
    "Design pattern · State",
    "A lifecycle enforced in code and in the database",
    "Every status change goes through ProposalStateMachine::transition() — and a MySQL trigger backs it up.",
)
bw, bh = 2.18, 0.98
state_xs = [MARGIN, MARGIN + bw + 1.07, MARGIN + 2 * (bw + 1.07), MARGIN + 3 * (bw + 1.07)]
centers = [x + bw / 2 for x in state_xs]
row1_y, row2_y = 1.9, 4.0
loop_y = 5.3
# Connectors first so the boxes sit cleanly on top.
for i in range(3):
    add_arrow(slide, state_xs[i] + bw + 0.06, row1_y + bh / 2, state_xs[i + 1] - 0.06, row1_y + bh / 2)
add_arrow(slide, centers[2] + 0.08, row1_y + bh, centers[2] + 0.08, row2_y - 0.02)
add_arrow(slide, centers[2] + 0.08, 3.42, centers[3], 3.42, head=False)
add_arrow(slide, centers[3], 3.42, centers[3], row2_y - 0.02)
add_arrow(slide, centers[3], row2_y + bh, centers[3], loop_y, head=False)
add_arrow(slide, centers[3], loop_y, centers[1], loop_y, head=False)
add_arrow(slide, centers[1], loop_y, centers[1], row1_y + bh + 0.03)
add_text(slide, 6.9, 5.36, 3.1, 0.22, "revise & resubmit · version + 1", size=9.5, bold=True, color=AZURE, align=PP_ALIGN.CENTER)


def state_box(x, y, name, sub, fill=WHITE, line=RULE, name_size=12.3):
    add_rect(slide, x, y, bw, bh, fill=fill, line=line, radius=0.12)
    add_text(slide, x + 0.08, y + 0.17, bw - 0.16, 0.32, name, size=name_size, bold=True, color=NAVY, align=PP_ALIGN.CENTER)
    add_text(slide, x + 0.08, y + 0.56, bw - 0.16, 0.24, sub, size=9.3, color=INK_MUTED, align=PP_ALIGN.CENTER)


state_box(state_xs[0], row1_y, "Draft", "student edits")
state_box(state_xs[1], row1_y, "Submitted", "awaiting review", fill=TINT, line=AZURE)
state_box(state_xs[2], row1_y, "Under review", "adviser / chair", fill=TINT, line=AZURE)
state_box(state_xs[3], row1_y, "Approved", "final")
state_box(state_xs[2], row2_y, "Rejected", "final")
state_box(state_xs[3], row2_y, "Returned for revision", "student edits · v+1", name_size=11.2)
state_notes_cards = [
    ("ProposalStatus enum", "allowedTransitions() lists every legal edge; the UI hides impossible buttons."),
    ("ProposalStateMachine", "transition() authorizes the actor, guards duplicates and runs side effects in one DB transaction."),
    ("trg_proposals_status_guard", "MySQL trigger refuses illegal status writes even from raw SQL — the database wins."),
]
for idx, (title, body) in enumerate(state_notes_cards):
    x = strat_xs[idx]
    add_rect(slide, x, 5.75, strat_w, 1.0, fill=BG, line=RULE, radius=0.08)
    add_text(slide, x + 0.2, 5.88, strat_w - 0.4, 0.25, title, size=11.3, bold=True, color=NAVY, font=FONT_MONO if idx == 2 else FONT_SANS)
    add_text(slide, x + 0.2, 6.17, strat_w - 0.4, 0.5, body, size=10.0, color=INK_MUTED, line_spacing=1.02)
set_notes(
    slide,
    "Design pattern 2 — State.\n\n"
    "A proposal moves through six states: draft → submitted → under review → approved, rejected or returned for revision; a revised proposal goes back to submitted "
    "and its version increments. The ProposalStatus enum owns allowedTransitions(), so the UI hides impossible buttons and label()/tone() drive consistent badges.\n\n"
    "ProposalStateMachine::transition() is the only place the status changes: it rejects invalid transitions, authorizes the actor (students or the chair submit; "
    "advisers and the chair start review; only the chair decides), guards against duplicate titles on submission, and applies timestamps, decision attribution and "
    "versioning inside a database transaction.\n\n"
    "The MySQL trigger trg_proposals_status_guard repeats the same graph on purpose: it refuses an illegal status write even from raw SQL that never touches PHP.\n\n"
    "Demo cue: the chair proposal page shows the available actions (Start review, then Approve / Reject / Return for revision).\n"
    "Code: app/Enums/ProposalStatus.php, app/Services/Proposals/ProposalStateMachine.php, database/migrations/2026_12_02_000201_create_database_objects.php.",
)

# ==========================================================================
# SLIDE 7 — Database design (ADS)
# ==========================================================================
slide = add_header(
    prs,
    "Data model · ADS compliance",
    "A normalized schema with database-enforced rules",
    "MySQL 8.0 · InnoDB · third normal form — the database protects itself.",
)
metric_w = (CONTENT_W - 3 * 0.25) / 4
db_metrics = [
    ("18", "domain tables in 3NF"),
    ("10", "views for load, queue and reports"),
    ("4", "stored routines"),
    ("5", "triggers enforcing invariants"),
]
for idx, (value, caption) in enumerate(db_metrics):
    x = MARGIN + idx * (metric_w + 0.25)
    add_rect(slide, x, 1.72, metric_w, 1.2, fill=BG, line=RULE, radius=0.08)
    add_text(slide, x + 0.22, 1.83, metric_w - 0.44, 0.5, value, size=26, bold=True, color=NAVY)
    add_text(slide, x + 0.22, 2.38, metric_w - 0.44, 0.46, caption, size=10.5, color=INK_MUTED, line_spacing=1.0)
add_rect(slide, MARGIN, 3.08, 6.0, 3.66, fill=WHITE, line=RULE, radius=0.08)
add_text(slide, MARGIN + 0.28, 3.3, 5.44, 0.32, "What the schema guarantees", size=14, bold=True, color=NAVY)
add_bullets(
    slide,
    MARGIN + 0.28,
    3.82,
    5.44,
    2.75,
    [
        "18 domain tables cover users, academic structure, groups, profiles, proposals, matches, comments, attachments, notifications and audit logs",
        "Versioned proposals, threaded comments (parent_id) and proposal attachments",
        "Faculty capacity (max_advisees) and tagged specializations drive adviser load",
        "Separate DML, migration and reporting connections — transactions wrap every multi-row change",
        "10 views answer load, eligible advisers, review queue, duplicates and term-funnel questions",
        "5 triggers backstop status, group, capacity, high-match and role invariants",
    ],
    size=10.9,
    color=INK_MUTED,
    gap=5,
    line_spacing=1.02,
)
add_rect(slide, 6.95, 3.08, 5.68, 3.66, fill=BG, line=RULE, radius=0.08)
add_text(slide, 7.23, 3.3, 5.12, 0.32, "The 18 domain tables", size=14, bold=True, color=NAVY)
domain_tables = [
    "users", "departments", "programs",
    "specializations", "academic_terms", "student_profiles",
    "faculty_profiles", "faculty_specializations", "capstone_groups",
    "group_members", "adviser_assignments", "proposals",
    "proposal_tokens", "similarity_matches", "proposal_comments",
    "proposal_attachments", "notifications", "audit_logs",
]
chip_w = (5.12 - 2 * 0.12) / 3
for idx, name in enumerate(domain_tables):
    col, row = idx % 3, idx // 3
    cx = 7.23 + col * (chip_w + 0.12)
    cy = 3.82 + row * 0.44
    add_rect(slide, cx, cy, chip_w, 0.34, fill=WHITE, line=RULE, radius=0.3)
    fs = 8.0 if len(name) <= 18 else 7.0
    add_text(slide, cx + 0.04, cy, chip_w - 0.08, 0.34, name, size=fs, color=NAVY, font=FONT_MONO, align=PP_ALIGN.CENTER, anchor=MSO_ANCHOR.MIDDLE)
add_text(
    slide,
    7.23,
    6.44,
    5.12,
    0.22,
    "Plus Laravel support tables: sessions, cache, jobs, personal access tokens, password resets.",
    size=8.8,
    color=INK_LIGHT,
)
set_notes(
    slide,
    "Database design — ADS compliance.\n\n"
    "The schema is in third normal form on MySQL 8.0: 18 domain tables plus Laravel's support tables. It includes 10 views for load, eligible advisers, the review queue, "
    "duplicates and term funnels; 4 stored routines; and 5 triggers that enforce status, group status, capacity, high-match audit and role-change rules.\n\n"
    "Why deliberate redundancy? The application produces good error messages, and the triggers make the invariants true for any statement — even one that never calls "
    "the application. Separate DML, DDL/migration and reporting connections keep privileges apart, and transactions wrap multi-row changes.\n\n"
    "Evidence: database/migrations/ (all tables, views, routines and triggers) and docs/ADS_Documentation.pdf.",
)

# ==========================================================================
# SLIDE 8 — API surface
# ==========================================================================
slide = add_header(
    prs,
    "API development",
    "A small, consistent REST API",
    "routes/api.php · Sanctum token auth · same policies and state machine as the web UI.",
)
add_rect(slide, MARGIN, 1.72, 7.55, 5.03, fill=WHITE, line=RULE, radius=0.05)
add_text(slide, MARGIN + 0.28, 1.86, 1.15, 0.22, "METHOD", size=8.5, bold=True, color=INK_LIGHT)
add_text(slide, MARGIN + 1.6, 1.86, 2.7, 0.22, "ENDPOINT", size=8.5, bold=True, color=INK_LIGHT)
add_text(slide, MARGIN + 4.4, 1.86, 3.0, 0.22, "PURPOSE", size=8.5, bold=True, color=INK_LIGHT)
add_rect(slide, MARGIN + 0.28, 2.14, 7.0, 0.012, RULE)
api_rows = [
    ("POST", "/api/auth/token", "Issue token · throttle: login (5/min)"),
    ("DELETE", "/api/auth/token", "Revoke the current token"),
    ("GET", "/api/user", "Current id, name, email, role"),
    ("GET · POST", "/api/proposals", "List / create proposals"),
    ("GET · PATCH · DELETE", "/api/proposals/{proposal}", "Show / update / delete"),
    ("POST", "/api/proposals/{proposal}/submit", "Submit via state machine"),
    ("POST", "/api/similarity/preview", "Live archive check · 30/min"),
    ("GET", "/api/queue/status", "Queue worker health"),
]
row_y0, row_h = 2.24, 0.53
for i, (method, path, purpose) in enumerate(api_rows):
    y = row_y0 + i * row_h
    add_pill(slide, MARGIN + 0.28, y + 0.11, 1.15, 0.28, method, fill=TINT, color=NAVY, size=7.8 if len(method) > 9 else 8.3)
    add_text(slide, MARGIN + 1.6, y + 0.12, 2.75, 0.26, path, size=9.5, color=INK, font=FONT_MONO)
    add_text(slide, MARGIN + 4.4, y + 0.12, 3.05, 0.26, purpose, size=9.9, color=INK_MUTED)
    if i < len(api_rows) - 1:
        add_rect(slide, MARGIN + 0.28, y + row_h - 0.015, 7.0, 0.01, RULE)
rx, rw = 8.45, 4.18
add_rect(slide, rx, 1.72, rw, 2.72, fill=WHITE, line=RULE, radius=0.06)
add_text(slide, rx + 0.22, 1.86, rw - 0.44, 0.28, "Status codes", size=13, bold=True, color=NAVY)
statuses = [
    ("200/201", "OK / created"),
    ("401", "Unauthenticated — missing/bad token"),
    ("403", "Forbidden — role or group policy"),
    ("404", "Not found"),
    ("422", "Validation error — per-field messages"),
    ("429", "Too many requests"),
]
for i, (code, desc) in enumerate(statuses):
    y = 2.24 + i * 0.35
    add_pill(slide, rx + 0.22, y, 0.68, 0.25, code, fill=BG, color=NAVY, line=RULE, size=8.2)
    add_text(slide, rx + 1.0, y + 0.01, rw - 1.22, 0.25, desc, size=9.9, color=INK_MUTED)
add_rect(slide, rx, 4.62, rw, 2.13, fill=BG, line=RULE, radius=0.06)
add_text(slide, rx + 0.22, 4.76, rw - 0.44, 0.28, "Named rate limiters", size=13, bold=True, color=NAVY)
add_bullets(
    slide,
    rx + 0.22,
    5.14,
    rw - 0.44,
    1.45,
    [
        "api — 60 / min per user or IP",
        "similarity-preview — 30 / min",
        "login — 5 / min per email + IP",
        "register — 6 / min",
    ],
    size=10.5,
    color=INK_MUTED,
    gap=4,
)
add_text(
    slide,
    rx + 0.22,
    6.2,
    rw - 0.44,
    0.36,
    "Exceeded limits return 429 Too Many Requests — clients should back off and retry.",
    size=9.4,
    italic=True,
    color=INK_LIGHT,
    line_spacing=1.0,
)
set_notes(
    slide,
    "Part 3 — API development.\n\n"
    "routes/api.php keeps a deliberately small, consistent surface. Unsafe requests use the right HTTP verbs and status codes, and token issuing is throttled.\n\n"
    "The key point: the API is a first-class consumer, not a second-class copy. It uses the same ProposalPolicy and the same ProposalStateMachine as the web UI, so "
    "an API call cannot approve a proposal that the web UI would refuse.\n\n"
    "Status codes: 200/201 success, 401 unauthenticated, 403 forbidden by role or group policy, 404 not found, 422 validation errors with field-level messages, "
    "429 throttled.\n\n"
    "Optional terminal demo: POST /api/auth/token with an account, then GET /api/user with Authorization: Bearer <token>; call a proposal endpoint without a token to show 401, "
    "and post an invalid title to show 422. Throttles: api 60/min, similarity-preview 30/min, login 5/min.\n\n"
    "Code: routes/api.php, app/Http/Controllers/Api/AuthController.php, app/Http/Controllers/Api/ProposalController.php, app/Providers/AppServiceProvider.php.",
)

# ==========================================================================
# SLIDE 9 — Security layers
# ==========================================================================
slide = add_header(
    prs,
    "API security · application hardening",
    "Security at every layer",
    "The same guards protect the web UI and the API.",
)
security_cards = [
    ("Authentication", "Session guard for the web; Sanctum bearer tokens for the API. Sign-in attempts are throttled at 5 per minute per email and IP."),
    ("Authorization", "ProposalPolicy and CapstoneGroupPolicy plus role middleware: students act only on their group, advisers only on advisees, the chair decides."),
    ("Validation", "Dedicated Form Requests on every write; controllers persist only validated input; failures return 422 with field-level messages."),
    ("Rate limiting", "Named limiters in AppServiceProvider: api 60/min, similarity-preview 30/min, login 5/min, register 6/min — keyed per user or email + IP."),
    ("Hardening", "CSP nonce and SecurityHeaders middleware; CSRF tokens on forms; hashed passwords; private notes scoped to chair, admin and assigned adviser."),
    ("Accountability", "Audit log rows on status changes, adviser assignment overrides and role changes; queued notifications; retention pruning by scheduler."),
]
sec_w, sec_h = 3.77, 2.15
sec_xs = [MARGIN, MARGIN + sec_w + 0.31, MARGIN + 2 * (sec_w + 0.31)]
for idx, (heading, body) in enumerate(security_cards):
    col, row = idx % 3, idx // 3
    x = sec_xs[col]
    y = 1.72 + row * 2.3
    add_rect(slide, x, y, sec_w, sec_h, fill=WHITE, line=RULE, radius=0.08)
    add_rect(slide, x + 0.24, y + 0.24, 0.34, 0.06, AZURE)
    add_text(slide, x + 0.24, y + 0.42, sec_w - 0.48, 0.3, heading, size=13.5, bold=True, color=NAVY)
    add_text(slide, x + 0.24, y + 0.86, sec_w - 0.48, 1.15, body, size=10.8, color=INK_MUTED, line_spacing=1.06)
add_rect(slide, MARGIN, 6.35, CONTENT_W, 0.42, fill=TINT, radius=0.12)
add_text(
    slide,
    MARGIN + 0.25,
    6.35,
    CONTENT_W - 0.5,
    0.42,
    "Security is enforced server-side — the browser UI only reflects what policies, validation and rate limiters already allow.",
    size=10.8,
    bold=True,
    color=NAVY,
    anchor=MSO_ANCHOR.MIDDLE,
    align=PP_ALIGN.CENTER,
)
set_notes(
    slide,
    "Part 4 — API security. Defense in depth, not a single gate.\n\n"
    "Authentication: session guard for browser users, Sanctum bearer tokens for API clients. Authorization: ProposalPolicy and CapstoneGroupPolicy combined with role "
    "middleware — a student sees only their own group's proposal, an adviser only their advisees, and only the chair decides.\n"
    "Validation: every write has a Form Request; controllers operate only on validated input and return 422 with field-level messages. Rate limiting uses named limiters "
    "in AppServiceProvider (api 60/min, similarity-preview 30/min, login 5/min, register 6/min).\n"
    "Hardening: CSP nonce + SecurityHeaders middleware, CSRF tokens on forms, hashed passwords, private comments restricted to chair/admin/assigned adviser. "
    "Accountability: audit log rows for status changes, overrides and role changes; queued notifications; retention pruning via scheduler.\n\n"
    "Demo cue — prove the failures: 401 without a token, 403 with a valid token but wrong role or group, 422 with invalid input, 429 after repeated login failures.\n"
    "Code: app/Policies, app/Http/Requests, app/Http/Middleware/SecurityHeaders.php, app/Providers/AppServiceProvider.php, app/Http/Controllers/Auth/LoginController.php.",
)

# ==========================================================================
# SLIDE 10 — Auth flows + sessions & cookies bonus
# ==========================================================================
slide = add_header(
    prs,
    "Authentication · session & token",
    "Two auth flows, one account model",
    "Same users, roles, and policies — different transport for browser and API.",
)
top_w = 5.85
top_xs = [MARGIN, MARGIN + top_w + 0.23]
add_rect(slide, top_xs[0], 1.72, top_w, 2.78, fill=WHITE, line=RULE, radius=0.08)
add_text(slide, top_xs[0] + 0.28, 1.9, 3.6, 0.32, "Web session", size=14, bold=True, color=NAVY)
add_pill(slide, top_xs[0] + top_w - 1.0, 1.92, 0.72, 0.26, "WEB", fill=TINT, color=AZURE, size=8.0)
add_bullets(
    slide,
    top_xs[0] + 0.28,
    2.4,
    top_w - 0.56,
    1.95,
    [
        "LoginController validates credentials and throttles at 5 attempts/min per email + IP",
        "session()->regenerate() on success; optional remember-me cookie",
        "Sessions live in the database — SESSION_DRIVER=database",
        "Logout: session()->invalidate() and regenerateToken()",
    ],
    size=11.0,
    color=INK_MUTED,
    gap=6,
    line_spacing=1.02,
)
add_rect(slide, top_xs[1], 1.72, top_w, 2.78, fill=WHITE, line=RULE, radius=0.08)
add_text(slide, top_xs[1] + 0.28, 1.9, 3.6, 0.32, "API token", size=14, bold=True, color=NAVY)
add_pill(slide, top_xs[1] + top_w - 1.0, 1.92, 0.72, 0.26, "API", fill=TINT, color=AZURE, size=8.0)
add_bullets(
    slide,
    top_xs[1] + 0.28,
    2.4,
    top_w - 0.56,
    1.95,
    [
        "POST /api/auth/token issues a Sanctum personal access token (throttle: login)",
        "Clients send it as Authorization: Bearer <token>",
        "auth:sanctum guards every protected API route",
        "DELETE /api/auth/token revokes the caller's currentAccessToken()",
    ],
    size=11.0,
    color=INK_MUTED,
    gap=6,
    line_spacing=1.02,
)
add_rect(slide, MARGIN, 4.76, CONTENT_W, 1.94, fill=BG, line=RULE, radius=0.08)
add_text(slide, MARGIN + 0.28, 4.95, 5.0, 0.3, "Bonus · Sessions & cookies", size=14, bold=True, color=NAVY)
add_pill(slide, MARGIN + CONTENT_W - 1.45, 4.97, 1.2, 0.26, "BONUS", fill=NAVY, color=WHITE, size=8.0)
bonus_cols = [
    (MARGIN + 0.28, "Sessions", "Server-side state in the database; the browser holds only the session cookie. Regenerated on login and invalidated on logout."),
    (MARGIN + 6.12, "Cookies", "thesishub_theme is queued with Cookie::queue(…, 60 * 24 * 365) for one year, encrypted by Laravel, and read by ShareThemePreference middleware."),
]
for cx, label, body in bonus_cols:
    add_text(slide, cx, 5.46, 5.5, 0.25, label, size=11.3, bold=True, color=AZURE)
    add_text(slide, cx, 5.76, 5.5, 0.86, body, size=11.2, color=INK_MUTED, line_spacing=1.06)
set_notes(
    slide,
    "Part 5 — Authentication, plus the sessions and cookies bonus points.\n\n"
    "Web flow: LoginController validates credentials, throttles sign-in at 5 attempts per minute per email + IP, regenerates the session on success (optional remember-me cookie), "
    "and on logout invalidates the session and regenerates the CSRF token. SESSION_DRIVER=database stores sessions server-side.\n\n"
    "API flow: POST /api/auth/token issues a Sanctum personal access token; clients send it as Authorization: Bearer <token>; auth:sanctum guards protected routes; "
    "DELETE /api/auth/token revokes the caller's currentAccessToken().\n\n"
    "Sessions & cookies bonus: sessions are server-side (database driver) and regenerated/invalidated at the right moments. The theme preference is a PHP-queued cookie: "
    "Cookie::queue('thesishub_theme', $theme, 60 * 24 * 365) — one year, encrypted by Laravel, shared with views/middleware so there is no theme flash.\n\n"
    "Code: app/Http/Controllers/Auth/LoginController.php, app/Http/Controllers/Api/AuthController.php, app/Http/Controllers/ThemePreferenceController.php, app/Http/Middleware/ShareThemePreference.php.",
)

# ==========================================================================
# SLIDE 11 — OpenAlex integration
# ==========================================================================
slide = add_header(
    prs,
    "External integration",
    "External enrichment that never blocks",
    "OpenAlexClient queries scholarly works at submission time — best-effort, with a safe fallback.",
)
left_x, left_w = MARGIN, 5.55
oa_steps = [
    ("ProposalStateMachine::transition()", "a student or the chair submits a proposal", False),
    ("SimilarityEngine::checkAgainstArchive()", "internal gate · three strategies · block at ≥ 70%", False),
    ("OpenAlexClient::searchByTitle()", "best-effort enrichment — non-blocking", True),
    ("Persist + verdict", "save score and matches, then transition or throw ProposalBlockedException", False),
]
box_h, arrow_gap = 0.78, 0.3
for idx, (title, sub, highlight) in enumerate(oa_steps):
    yy = 1.76 + idx * (box_h + arrow_gap)
    add_rect(slide, left_x, yy, left_w, box_h, fill=TINT if highlight else WHITE, line=AZURE if highlight else RULE, radius=0.1)
    add_text(slide, left_x + 0.22, yy + 0.12, left_w - 0.44, 0.26, title, size=11.4, bold=True, color=NAVY)
    add_text(slide, left_x + 0.22, yy + 0.42, left_w - 0.44, 0.24, sub, size=9.8, color=INK_MUTED)
    if highlight:
        add_pill(slide, left_x + left_w - 1.05, yy + 0.14, 0.85, 0.24, "FAIL-SOFT", fill=WHITE, color=AZURE, line=AZURE, size=6.8)
for idx in range(len(oa_steps) - 1):
    start_y = 1.76 + idx * (box_h + arrow_gap) + box_h
    add_arrow(slide, left_x + left_w / 2, start_y, left_x + left_w / 2, start_y + arrow_gap - 0.02)
add_rect(slide, 6.55, 1.76, 6.08, 4.02, fill=BG, line=RULE, radius=0.08)
add_text(slide, 6.83, 1.98, 5.52, 0.32, "What OpenAlex adds", size=14, bold=True, color=NAVY)
add_bullets(
    slide,
    6.83,
    2.5,
    5.52,
    3.0,
    [
        "Queries GET https://api.openalex.org/works?filter=title.search:… for up to 5 scholarly works",
        "Keeps title, publication year, citation count and top 5 concepts per work",
        "Stored on the proposal as external_enrichment.openalex with queried_at",
        "No API key required; base URL configurable via OPENALEX_BASE_URL",
        "4-second timeout; non-2xx, timeouts and invalid JSON return []",
        "Failures are logged at debug and swallowed — enrichment never blocks submission",
    ],
    size=11.0,
    color=INK_MUTED,
    gap=6,
    line_spacing=1.03,
)
add_rect(slide, 6.83, 4.94, 5.52, 0.62, fill=WHITE, line=RULE, radius=0.1)
add_text(
    slide,
    7.03,
    5.04,
    5.12,
    0.44,
    "catch (Throwable $e) → Log::debug(…) → return [];\nenrichment stays empty · the verdict still stands",
    size=8.7,
    color=NAVY,
    font=FONT_MONO,
    line_spacing=1.15,
)
add_rect(slide, MARGIN, 5.98, CONTENT_W, 0.76, fill=NAVY, radius=0.1)
add_text(
    slide,
    MARGIN + 0.3,
    5.98,
    CONTENT_W - 0.6,
    0.76,
    "Fail-soft by design: if OpenAlex is slow or down, the internal archive check still decides the verdict and the submission still completes.",
    size=12.2,
    bold=True,
    color=WHITE,
    anchor=MSO_ANCHOR.MIDDLE,
    align=PP_ALIGN.CENTER,
)
set_notes(
    slide,
    "Part 5 — External integration with OpenAlex.\n\n"
    "When a proposal is submitted, ProposalStateMachine::transition() runs the internal archive gate. It then calls OpenAlexClient::searchByTitle() as best-effort enrichment: "
    "an HTTP GET to api.openalex.org/works filtered by title, top 5 scholarly works, each stored with publication year, citation count and concepts under "
    "external_enrichment.openalex with queried_at.\n\n"
    "The important design choice is fail-soft: the client has a 4-second timeout; non-2xx responses, timeouts and bad JSON are caught, logged at debug and become an empty array. "
    "The submission flow never fails because an external service is unavailable — the internal archive check still decides the verdict.\n\n"
    "No API key is needed; the base URL is configurable via OPENALEX_BASE_URL / config/thesishub.php.\n"
    "Code: app/Services/External/OpenAlexClient.php, app/Services/Proposals/ProposalStateMachine.php (guardAgainstDuplicates).",
)

# ==========================================================================
# SLIDE 12 — PHP / JS split + PHP constructs
# ==========================================================================
slide = add_header(
    prs,
    "Server & client scripting · PHP constructs",
    "PHP on the server, JS as enhancement",
    "Every screen works without JavaScript; the browser only makes it faster and clearer.",
)
pw = 5.85
pxs = [MARGIN, MARGIN + pw + 0.23]
php_js = [
    (
        "PHP 8.4 — server-side",
        [
            "Blade renders every page; controllers split by role (Student, Adviser, Chair, Admin, Api)",
            "Backed enums (ProposalStatus, Role, SimilarityAlgorithm, SimilarityVerdict) with match expressions",
            "Services & repositories: Strategy similarity engine, ProposalStateMachine, OpenAlexClient",
            "Policies, Form Requests, Observers and queued notifications (ShouldQueue)",
            "Artisan commands & scheduler: database backup, restore, audit-log pruning",
        ],
    ),
    (
        "JavaScript & Vite — client-side",
        [
            "Progressive enhancement only: forms post normally and links navigate normally",
            "Theme toggle (localStorage + cookie), sidebar, menus, modals, toasts, command palette (Ctrl+K)",
            "Draft readiness meter, character counter and debounced similarity preview (POST /similarity-preview)",
            "Vite bundles CSS and JS locally — no external CDN; hashed assets for cache busting",
            "Self-hosted fonts and inline SVG icons via the x-icon Blade component",
        ],
    ),
]
for idx, (heading, bullets) in enumerate(php_js):
    x = pxs[idx]
    add_rect(slide, x, 1.72, pw, 3.62, fill=WHITE, line=RULE, radius=0.08)
    add_text(slide, x + 0.28, 1.9, pw - 0.56, 0.32, heading, size=14, bold=True, color=NAVY)
    add_bullets(slide, x + 0.28, 2.42, pw - 0.56, 2.75, bullets, size=11.0, color=INK_MUTED, gap=6, line_spacing=1.03)
add_rect(slide, MARGIN, 5.56, CONTENT_W, 1.18, fill=BG, line=RULE, radius=0.08)
add_text(slide, MARGIN + 0.28, 5.7, 8.0, 0.26, "PHP constructs you will see in the code", size=12, bold=True, color=NAVY)
construct_chips = [
    "Backed enums", "match expressions", "Readonly promoted properties", "Arrow functions & closures",
    "Custom domain exceptions", "Queued jobs & events", "Form Requests validation", "DB transactions",
]
chip_inner_x = MARGIN + 0.28
chip_inner_w = CONTENT_W - 0.56
chip_w2 = (chip_inner_w - 3 * 0.14) / 4
for idx, label in enumerate(construct_chips):
    col, row = idx % 4, idx // 4
    cx = chip_inner_x + col * (chip_w2 + 0.14)
    cy = 6.04 + row * 0.36
    add_rect(slide, cx, cy, chip_w2, 0.3, fill=WHITE, line=RULE, radius=0.3)
    add_text(slide, cx + 0.05, cy, chip_w2 - 0.1, 0.3, label, size=9.4, bold=True, color=NAVY, align=PP_ALIGN.CENTER, anchor=MSO_ANCHOR.MIDDLE)
set_notes(
    slide,
    "Parts 6 and 7 — Server/client scripting and PHP constructs.\n\n"
    "PHP 8.4 does the real work: Blade renders every page; controllers are split by role; backed enums and match expressions encode statuses, roles, algorithms and verdicts; "
    "services and repositories hold the Strategy similarity engine, the proposal state machine and the OpenAlex client; policies, Form Requests, observers and queued "
    "notifications cover access, validation and side effects; artisan commands and the scheduler handle backups, restore and audit-log pruning.\n\n"
    "JavaScript in resources/js/app.js is progressive enhancement only: forms post normally and links navigate normally. It adds the theme toggle, sidebar, menus, modals, toasts, "
    "command palette, draft readiness meter, character counter and the debounced similarity preview. Vite bundles CSS/JS locally with hashed filenames — no external CDN.\n\n"
    "PHP constructs to point at while walking the code: backed enums + match in app/Enums/ProposalStatus.php, readonly constructor promotion and DB transactions in "
    "app/Services/Proposals/ProposalStateMachine.php, arrow functions in SimilarityEngine, custom exceptions in app/Exceptions, queued notifications and jobs, Form Request "
    "validation in app/Http/Requests, and the x-icon Blade component in resources/views/components/icon.blade.php.",
)

# ==========================================================================
# SLIDE 13 — Screenshots / end-to-end walkthrough
# ==========================================================================
slide = add_header(
    prs,
    "End-to-end walkthrough",
    "The system, end to end",
)
shot_specs = [
    ("01_landing.png", "Landing page — aggregate archive stats; no titles exposed"),
    ("03_student_proposal.png", "Student workspace — draft readiness and stored archive match"),
    ("04_chair_proposals.png", "Chair review queue — status tabs, track filter, search"),
    ("05_chair_proposal_detail.png", "Proposal detail — archive comparison and decision context"),
]
img_w, img_h = 4.9, 2.45
grid_xs = [1.5665, 1.5665 + img_w + 0.4]
grid_ys = [1.3, 4.1]
cap_ys = [3.78, 6.58]
for idx, (filename, caption) in enumerate(shot_specs):
    col, row = idx % 2, idx // 2
    x, y = grid_xs[col], grid_ys[row]
    asset = ASSETS_DIR / filename
    if asset.exists():
        try:
            pic = slide.shapes.add_picture(str(asset), Inches(x), Inches(y), Inches(img_w), Inches(img_h))
            # Source shots are 1440x900 (16:10); show the top 80% so the frame is exactly 2:1.
            pic.crop_top = 0.0
            pic.crop_bottom = 0.2
            try:
                pic.line.color.rgb = RULE
                pic.line.width = Pt(0.75)
            except Exception:
                pass
        except Exception:
            add_rect(slide, x, y, img_w, img_h, fill=BG, line=RULE, radius=0.04)
            add_text(slide, x, y, img_w, img_h, f"Screenshot unavailable: {filename}", size=10.5, color=INK_LIGHT, align=PP_ALIGN.CENTER, anchor=MSO_ANCHOR.MIDDLE)
    else:
        add_rect(slide, x, y, img_w, img_h, fill=BG, line=RULE, radius=0.04)
        add_text(slide, x, y, img_w, img_h, f"[{filename}]\nsee the live demo", size=10.5, color=INK_LIGHT, align=PP_ALIGN.CENTER, anchor=MSO_ANCHOR.MIDDLE)
    add_text(slide, x + 0.02, cap_ys[row], img_w - 0.04, 0.24, caption, size=10.0, color=INK_MUTED)
set_notes(
    slide,
    "Part 8 — End-to-end walkthrough and usability. These screenshots are the fallback if the live demo has a problem.\n\n"
    "Live demo script (about 4 minutes):\n"
    "1) Open the landing page (/) — point out that only aggregate counts are public: approved titles, faculty profiles and similarity measures; no student title is exposed.\n"
    "2) Sign in as the student — student151@thesishub.test / password. Open My proposal (/my/proposal): show draft readiness, the track selector, the character counter and the "
    "stored matches panel; type a title similar to an archived one to show the live archive check; then submit for review and note that a high match is refused.\n"
    "3) Sign out and sign in as the chair — chair@thesishub.test / password. Open Review queue (/chair/proposals): filter by status and track; open a proposal to show the archive "
    "comparison, decision context and comments; Start review, then record a decision and show that it is attributed.\n"
    "4) If time allows, show the adviser / dashboard view and the audit log entry created by the decision.\n\n"
    "Usability points to mention: role-specific dashboards, plain-language empty states, confirmation dialogs, and every screen works without JavaScript.\n"
    "Screenshots live in scripts/presentation_assets/ and were captured from the running app at 1440x900.",
)

# ==========================================================================
# SLIDE 14 — Testing & quality
# ==========================================================================
slide = add_header(
    prs,
    "Quality assurance",
    "Tested, formatted, and checked in CI",
    "PHPUnit feature and unit tests, Laravel Pint, and a GitHub Actions workflow against MySQL 8.0.",
)
qa_metrics = [
    ("13", "PHPUnit test files"),
    ("63", "test methods across feature + unit tests"),
    ("Pint", "Laravel preset — code style enforced"),
    ("CI", "GitHub Actions · MySQL 8.0 service"),
]
for idx, (value, caption) in enumerate(qa_metrics):
    x = MARGIN + idx * (metric_w + 0.25)
    add_rect(slide, x, 1.72, metric_w, 1.2, fill=BG, line=RULE, radius=0.08)
    add_text(slide, x + 0.22, 1.83, metric_w - 0.44, 0.5, value, size=26, bold=True, color=NAVY)
    add_text(slide, x + 0.22, 2.38, metric_w - 0.44, 0.46, caption, size=10.5, color=INK_MUTED, line_spacing=1.0)
add_rect(slide, MARGIN, 3.08, 6.55, 3.66, fill=WHITE, line=RULE, radius=0.08)
add_text(slide, MARGIN + 0.28, 3.3, 6.0, 0.32, "What the suite covers", size=14, bold=True, color=NAVY)
add_bullets(
    slide,
    MARGIN + 0.28,
    3.82,
    6.0,
    2.75,
    [
        "Authentication: login page, valid/invalid/disabled accounts, throttling, logout clears session",
        "Authorization: students, advisers and chairs scoped by group over HTTP; API delete rules",
        "State machine + trigger: clean submit, audit row, near-duplicate blocked, attributed decision, revision versioning, raw illegal write refused",
        "Adviser capacity, analytics, registration domains, audit retention, production seeder guard, role page smoke tests",
        "Unit tests: Jaccard / Trigram / Weighted strategies and the text normalizer",
    ],
    size=10.9,
    color=INK_MUTED,
    gap=6,
    line_spacing=1.03,
)
add_rect(slide, 7.45, 3.08, 5.18, 3.66, fill=WHITE, line=RULE, radius=0.08)
add_text(slide, 7.73, 3.3, 4.62, 0.32, "Checks and continuous integration", size=14, bold=True, color=NAVY)
add_rect(slide, 7.7, 3.76, 4.68, 1.2, fill=BG, line=RULE, radius=0.06)
add_text(
    slide,
    7.88,
    3.88,
    4.35,
    0.98,
    "vendor/bin/pint --test app bootstrap/app.php \\\n    config database routes tests\nphp artisan test   # against MySQL thesishub_test\nnpm run build",
    size=8.9,
    color=NAVY,
    font=FONT_MONO,
    line_spacing=1.12,
)
add_text(
    slide,
    7.73,
    5.14,
    4.62,
    1.4,
    "GitHub Actions runs the same checks on pull requests and pushes to main with a MySQL 8.0 service, PHP 8.4 and Node 22, and enables log_bin_trust_function_creators so triggers and routines can be created.",
    size=10.5,
    color=INK_MUTED,
    line_spacing=1.08,
)
set_notes(
    slide,
    "Testing and quality.\n\n"
    "The suite has 13 PHPUnit test files with 63 test methods, mostly feature tests: authentication, authorization by role and group over HTTP, the proposal state machine "
    "and database trigger, adviser capacity, analytics, registration domains, audit retention, the production seeder guard, role page smoke tests, API delete rules, plus unit "
    "tests for the similarity strategies and the text normalizer.\n\n"
    "Laravel Pint enforces the project code style. GitHub Actions (.github/workflows/tests.yml) runs the same checks on pull requests and pushes to main with a MySQL 8.0 "
    "service, PHP 8.4 and Node 22, enabling log_bin_trust_function_creators so the stored routines and triggers can be created in CI.\n\n"
    "Note: the full suite needs a clean MySQL test database (thesishub_test); locally that is `php artisan test` with the testing env configured.",
)

# ==========================================================================
# SLIDE 15 — Closing
# ==========================================================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
set_bg(slide, NAVY)
add_rect(slide, 0, 0, SLIDE_W, 0.12, AZURE)
add_text(slide, 1.0, 2.05, 11.333, 1.05, "Thank you", size=54, bold=True, color=WHITE, align=PP_ALIGN.CENTER)
add_text(slide, 1.0, 3.3, 11.333, 0.6, "Questions?", size=32, color=AZURE_SOFT, align=PP_ALIGN.CENTER)
add_rect(slide, SLIDE_W / 2 - 0.6, 4.2, 1.2, 0.03, AZURE_SOFT)
add_text(slide, 1.0, 4.5, 11.333, 0.4, "Every title checked before it reaches the panel.", size=17, italic=True, color=PALE, align=PP_ALIGN.CENTER)
add_text(slide, 1.0, 6.0, 11.333, 0.3, "ThesisHub · ITPE 130 Final Project · College of Computer Studies", size=11.5, color=PALE, align=PP_ALIGN.CENTER)
set_notes(
    slide,
    "Closing. Recap the three guarantees in one breath: ThesisHub screens every title against the archive with interchangeable strategies, balances adviser load with "
    "capacity-aware assignments, and enforces a single lifecycle in both application code and the database — backed by session and token authentication, rate limiting, "
    "auditing, and fail-soft OpenAlex enrichment.\n\n"
    "Thank the panel and open the floor for questions. Keep docs/RUBRIC_PRESENTATION_SCRIPT.md handy — its cheat sheet and Q&A bank map each rubric criterion to the "
    "slide and the file where the evidence lives. If a question goes deep, walk to the code: app/Services/Similarity, app/Services/Proposals, routes/api.php, app/Policies.",
)

# --------------------------------------------------------------------------
# Footers, sanity checks, save
# --------------------------------------------------------------------------
for index, s in enumerate(prs.slides, start=1):
    if 2 <= index <= TOTAL_SLIDES - 1:
        add_footer(s, index)

assert len(prs.slides) == TOTAL_SLIDES, f"Expected {TOTAL_SLIDES} slides, built {len(prs.slides)}"

OUTPUT_PATH.parent.mkdir(parents=True, exist_ok=True)
prs.save(str(OUTPUT_PATH))
print(f"Saved: {OUTPUT_PATH} ({TOTAL_SLIDES} slides)")

