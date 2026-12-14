#!/usr/bin/env python
"""
Generate WST2_Documentation.docx, ADS_Documentation.docx, and Final_Presentation.pptx
for ThesisHub capstone title vetting system.
"""

from docx import Document
from docx.shared import Inches, Pt, Cm, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_TAB_ALIGNMENT, WD_TAB_LEADER
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.style import WD_STYLE_TYPE
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
import datetime
import os
import re
import zipfile

OUTPUT_DIR = os.path.join(
    os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'docs'
)

# Brand typography. IBM Plex is bundled with the application, so the
# documents match the product instead of falling back to Calibri.
FONT_SANS = 'IBM Plex Sans'
FONT_MONO = 'IBM Plex Mono'

NAVY = RGBColor(0x07, 0x3C, 0x73)
AZURE = RGBColor(0x00, 0x5F, 0xB0)
INK = RGBColor(0x16, 0x20, 0x2B)
INK_MUTED = RGBColor(0x55, 0x5D, 0x6B)
WHITE = RGBColor(0xFF, 0xFF, 0xFF)


def _set_style_font(style, name):
    style.font.name = name
    rpr = style.element.get_or_add_rPr()
    rfonts = rpr.find(qn('w:rFonts'))
    if rfonts is None:
        rfonts = OxmlElement('w:rFonts')
        rpr.append(rfonts)
    for attr in ('w:ascii', 'w:hAnsi', 'w:cs', 'w:eastAsia'):
        rfonts.set(qn(attr), name)


def apply_brand_typography(doc):
    """Make IBM Plex Sans the default for body text, headings and tables."""
    normal = doc.styles['Normal']
    _set_style_font(normal, FONT_SANS)
    normal.font.size = Pt(10.5)
    normal.paragraph_format.space_after = Pt(6)
    normal.paragraph_format.line_spacing = 1.15

    for style_name in (
        'Heading 1', 'Heading 2', 'Heading 3', 'Heading 4',
        'Title', 'Subtitle', 'List Bullet', 'List Number', 'Caption',
    ):
        try:
            _set_style_font(doc.styles[style_name], FONT_SANS)
        except KeyError:
            continue


def shade_cell(cell, hex_fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shading = OxmlElement('w:shd')
    shading.set(qn('w:val'), 'clear')
    shading.set(qn('w:color'), 'auto')
    shading.set(qn('w:fill'), hex_fill)
    # w:shd must precede these elements inside w:tcPr.
    tc_pr.insert_element_before(
        shading,
        'w:noWrap', 'w:tcMar', 'w:textDirection', 'w:tcFitText', 'w:vAlign', 'w:hideMark',
    )


def rebrand_ooxml_fonts(path):
    """Replace Calibri in theme/style parts so nothing falls back to the default."""
    temp_path = path + '.tmp'
    with zipfile.ZipFile(path, 'r') as src, zipfile.ZipFile(temp_path, 'w', zipfile.ZIP_DEFLATED) as dst:
        for item in src.infolist():
            data = src.read(item.filename)
            if item.filename.endswith('.xml') and (
                item.filename.startswith('word/theme/')
                or item.filename == 'word/styles.xml'
                or item.filename.startswith('ppt/theme/')
            ):
                data = data.replace(b'Calibri', FONT_SANS.encode('utf-8'))
            dst.writestr(item, data)
    os.replace(temp_path, path)


def add_heading_style(doc, level, text):
    heading = doc.add_heading(text, level=level)
    for run in heading.runs:
        run.font.color.rgb = NAVY
        run.font.name = FONT_SANS
    return heading

WST2_TOC = [
    (1, '1. Introduction'),
    (2, '1.1 Purpose'),
    (2, '1.2 Scope'),
    (2, '1.3 Definitions and Acronyms'),
    (1, '2. System Architecture'),
    (2, '2.1 High-Level Overview'),
    (2, '2.2 Design Patterns'),
    (2, '2.3 Directory Structure (Key Paths)'),
    (1, '3. Functional Specification'),
    (2, '3.1 User Roles'),
    (2, '3.2 Proposal Lifecycle'),
    (2, '3.3 Similarity Algorithms'),
    (2, '3.4 Adviser Load Balancing'),
    (2, '3.5 External Enrichment (OpenAlex)'),
    (2, '3.6 Operator Console (Admin)'),
    (2, '3.7 Review Collaboration and Notifications'),
    (2, '3.8 Submission Windows and Attachments'),
    (2, '3.9 Department Analytics'),
    (1, '4. API Specification'),
    (2, '4.1 Authentication'),
    (2, '4.2 Proposal Endpoints'),
    (2, '4.3 Error Response Format'),
    (1, '5. Security'),
    (2, '5.1 Authentication & Authorization'),
    (2, '5.2 HTTP Security Headers (SecurityHeaders Middleware)'),
    (2, '5.3 Database Privilege Separation'),
    (1, '6. Testing'),
    (2, '6.1 Test Suite Overview'),
    (1, '7. Deployment & Operations'),
    (2, '7.1 Requirements'),
    (2, '7.2 Backup & Restore'),
    (2, '7.3 Scheduled Jobs'),
    (2, '7.4 Submission Windows'),
    (1, '8. Appendix'),
    (2, '8.1 Configuration Reference'),
    (2, '8.2 Known Limitations & Future Work'),
]


def add_contents(doc, sections):
    """Static contents list with dot leaders.

    Word's TOC field is only populated when the document is opened and the
    field refreshed, which leaves a placeholder in an exported PDF. These rows
    are real text; a second pass fills the page tokens from the rendered PDF,
    so the printed contents is always correct.
    """
    for index, (level, text) in enumerate(sections, 1):
        paragraph = doc.add_paragraph()
        fmt = paragraph.paragraph_format
        fmt.tab_stops.add_tab_stop(Inches(6.5), WD_TAB_ALIGNMENT.RIGHT, WD_TAB_LEADER.DOTS)
        fmt.line_spacing = 1.0
        fmt.space_before = Pt(5 if level == 1 else 0)
        fmt.space_after = Pt(1 if level == 1 else 0)
        if level == 2:
            fmt.left_indent = Inches(0.22)

        label = paragraph.add_run(text)
        label.bold = level == 1
        label.font.size = Pt(10.5 if level == 1 else 10)
        label.font.name = FONT_SANS
        label.font.color.rgb = NAVY if level == 1 else INK

        page = paragraph.add_run(f'\t{{{{P{index}}}}}')
        page.font.size = Pt(10.5 if level == 1 else 10)
        page.font.name = FONT_SANS
        page.font.color.rgb = INK


def add_styled_paragraph(doc, text, bold=False, italic=False, size=10.5, alignment=None):
    p = doc.add_paragraph()
    run = p.add_run(text)
    run.bold = bold
    run.italic = italic
    run.font.size = Pt(size)
    run.font.name = FONT_SANS
    if alignment:
        p.alignment = alignment
    return p

def _no_split(row):
    """Keep a table row on one page instead of tearing it in half."""
    tr_pr = row._tr.get_or_add_trPr()
    if tr_pr.find(qn('w:cantSplit')) is None:
        tr_pr.append(OxmlElement('w:cantSplit'))


def _repeat_header(row):
    tr_pr = row._tr.get_or_add_trPr()
    if tr_pr.find(qn('w:tblHeader')) is None:
        tr_pr.append(OxmlElement('w:tblHeader'))


def _soft_wrap(value):
    """Give long identifiers a break point at arrows and parentheses."""
    text = str(value).replace('→', ' → ').replace('(', ' (')
    return re.sub(r' {2,}', ' ', text)


def add_table(doc, headers, rows, col_widths=None, font_size=9.5):
    table = doc.add_table(rows=1 + len(rows), cols=len(headers))
    table.style = 'Table Grid'
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = col_widths is None

    if col_widths:
        # Word and LibreOffice both honour fixed widths only when the table
        # layout is declared fixed; otherwise they re-flow the columns.
        tbl_pr = table._tbl.tblPr
        layout = OxmlElement('w:tblLayout')
        layout.set(qn('w:type'), 'fixed')
        tbl_pr.append(layout)

    _repeat_header(table.rows[0])

    # Header row: navy fill, white semibold text.
    for i, header in enumerate(headers):
        cell = table.rows[0].cells[i]
        cell.text = header
        shade_cell(cell, '073C73')
        for paragraph in cell.paragraphs:
            paragraph.paragraph_format.space_after = Pt(2)
            for run in paragraph.runs:
                run.bold = True
                run.font.size = Pt(font_size)
                run.font.name = FONT_SANS
                run.font.color.rgb = WHITE

    # Data rows with a subtle alternating tint.
    for r, row_data in enumerate(rows):
        _no_split(table.rows[r + 1])
        for c, value in enumerate(row_data):
            cell = table.rows[r + 1].cells[c]
            cell.text = _soft_wrap(value)
            if r % 2 == 1:
                shade_cell(cell, 'F2F6FA')
            for paragraph in cell.paragraphs:
                paragraph.paragraph_format.space_after = Pt(2)
                for run in paragraph.runs:
                    run.font.size = Pt(font_size)
                    run.font.name = FONT_SANS
                    run.font.color.rgb = INK

    if col_widths:
        # Cell widths alone are advisory. LibreOffice and Word lay a fixed
        # table out from w:tblGrid, so the grid columns must be rewritten or
        # every column stays equal.
        tbl = table._tbl
        tbl_w = tbl.tblPr.find(qn('w:tblW'))
        if tbl_w is None:
            tbl_w = OxmlElement('w:tblW')
            tbl.tblPr.append(tbl_w)
        tbl_w.set(qn('w:type'), 'dxa')
        tbl_w.set(qn('w:w'), str(int(sum(col_widths) * 1440)))

        grid = tbl.find(qn('w:tblGrid'))
        if grid is not None:
            for col, width in zip(grid.findall(qn('w:gridCol')), col_widths):
                col.set(qn('w:w'), str(int(width * 1440)))

        for i, width in enumerate(col_widths):
            for row in table.rows:
                row.cells[i].width = Inches(width)

    return table

# =====================================================================
# WST2 DOCUMENTATION
# =====================================================================

print("Generating WST2_Documentation.docx...")

wst2 = Document()
apply_brand_typography(wst2)

# Title page
for _ in range(4):
    wst2.add_paragraph()

title = wst2.add_paragraph()
title.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = title.add_run('ThesisHub')
run.font.size = Pt(36)
run.bold = True
run.font.name = FONT_SANS
run.font.color.rgb = RGBColor(0x07, 0x3C, 0x73)

subtitle = wst2.add_paragraph()
subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = subtitle.add_run('Capstone Title Vetting and Adviser Load Balancing System')
run.font.size = Pt(18)
run.font.name = FONT_SANS
run.font.color.rgb = RGBColor(0x07, 0x3C, 0x73)

wst2.add_paragraph()
wst2.add_paragraph()

meta = wst2.add_paragraph()
meta.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = meta.add_run('WST2 Documentation\nWeb Systems and Technologies 2')
run.font.size = Pt(14)

wst2.add_paragraph()
meta2 = wst2.add_paragraph()
meta2.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = meta2.add_run(f'Generated: {datetime.date.today().strftime("%B %d, %Y")}')
run.font.size = Pt(12)

meta3 = wst2.add_paragraph()
meta3.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = meta3.add_run('College of Computer Studies\nCapstone Project — ITPE 130 (IPT2), WST2, ADS')
run.font.size = Pt(12)

wst2.add_page_break()

# Table of Contents
add_heading_style(wst2, 1, 'Table of Contents')
add_contents(wst2, WST2_TOC)
wst2.add_page_break()

# 1. Introduction
add_heading_style(wst2, 1, '1. Introduction')
add_heading_style(wst2, 2, '1.1 Purpose')
add_styled_paragraph(wst2, 
    'This document describes the design, implementation, and operation of ThesisHub, '
    'a capstone title vetting and adviser load balancing system developed for the '
    'College of Computer Studies. ThesisHub ensures that every capstone proposal is '
    'checked against the department archive for duplicate or near-duplicate titles, '
    'balances adviser assignments against declared capacities, and maintains an '
    'attributable audit trail for every decision.')

add_heading_style(wst2, 2, '1.2 Scope')
add_styled_paragraph(wst2, 
    'ThesisHub covers the complete proposal lifecycle from draft through final decision, '
    'including: duplicate detection using three similarity algorithms, adviser capacity '
    'management with database-enforced limits, role-based access control (Student, '
    'Adviser, Chair, Admin), and a full REST API mirroring the web interface. The system '
    'also provides an operator console for account, term and reference-data administration; '
    'threaded review comments and in-app notifications; versioned proposal attachments; '
    'term-level submission windows; and a department analytics screen. It integrates with '
    'the OpenAlex scholarly API for external title enrichment.')
add_styled_paragraph(wst2,
    'The Admin role is deliberately operational, not academic: administrators manage the '
    'platform (accounts, terms, reference data, faculty capacity, audit and backups) but '
    'cannot approve or reject proposals or assign advisers. Those decisions remain with '
    'the Chair so that academic authority is never delegated to IT operations.')

add_heading_style(wst2, 2, '1.3 Definitions and Acronyms')
acronyms = [
    ['Term', 'Definition'],
    ['ThesisHub', 'The capstone title vetting and adviser load balancing system'],
    ['Jaccard', 'Word overlap similarity coefficient (intersection ÷ union)'],
    ['Trigram', 'Character 3-gram similarity for spelling variant detection'],
    ['Keyword Overlap', 'Weighted term-frequency similarity measure'],
    ['OpenAlex', 'Free scholarly API (openalex.org) for paper metadata'],
    ['Sanctum', 'Laravel API token authentication package'],
    ['CSP', 'Content Security Policy'],
    ['WST2', 'Web Systems and Technologies 2'],
    ['ADS', 'Advanced Database Systems'],
    ['IPT2', 'Industry Project Training 2 (ITPE 130)'],
]
add_table(wst2, ['Term', 'Definition'], acronyms[1:])
wst2.add_paragraph()

# 2. System Architecture
add_heading_style(wst2, 1, '2. System Architecture')
add_heading_style(wst2, 2, '2.1 High-Level Overview')
add_styled_paragraph(wst2, 
    'ThesisHub is a Laravel 13 application (PHP 8.4) with a MySQL 8.0 database. '
    'The frontend uses Blade templates with vanilla JavaScript and custom CSS '
    '(IBM Plex Sans/Mono fonts, no external CDN dependencies). Three database '
    'connections enforce privilege separation:')

arch_rows = [
    ['mysql (thesishub_app)', 'Runtime DML', 'SELECT, INSERT, UPDATE, DELETE on application tables'],
    ['mysql_admin (thesishub_admin)', 'Migrations/DDL', 'CREATE, ALTER, DROP, TRIGGER, ROUTINE'],
    ['mysql_report (thesishub_report)', 'Reporting', 'SELECT on reporting views only'],
]
add_table(wst2, ['Connection / User', 'Purpose', 'Privileges'], arch_rows)
wst2.add_paragraph()

add_heading_style(wst2, 2, '2.2 Design Patterns')
patterns = [
    ['Pattern', 'Where Applied', 'Rationale'],
    ['Strategy', 'SimilarityEngine with JaccardStrategy, TrigramStrategy, KeywordOverlapStrategy', 'Runtime-selectable algorithm; new measures added without modifying callers'],
    ['Repository', 'ProposalRepository, AdviserRepository with interfaces', 'Single definition of "review queue", "archive", "load board" shared by web and API'],
    ['Observer', 'ProposalObserver, CapstoneGroupObserver, AdviserAssignmentObserver', 'Append-only audit logging decoupled from controllers'],
    ['State Machine', 'ProposalStateMachine with typed exceptions', 'Centralized lifecycle enforcement; database trigger mirrors rules'],
]
add_table(wst2, ['Pattern', 'Where Applied', 'Rationale'], patterns[1:])
wst2.add_paragraph()

add_heading_style(wst2, 2, '2.3 Directory Structure (Key Paths)')
dirs = [
    'app/Http/Controllers/ — Chair, Adviser, Student, Admin, Api, Auth',
    'app/Http/Controllers/Admin/ — Users, Terms, Reference data, Faculty, Audit, System',
    'app/Services/Similarity/ — Strategy implementations + SimilarityEngine',
    'app/Services/Proposals/ — ProposalStateMachine, ProposalDraftService',
    'app/Services/Admin/ — UserProvisioner, TermManager',
    'app/Services/External/ — OpenAlexClient',
    'app/Repositories/ — Eloquent implementations + interfaces',
    'app/Policies/ — ProposalPolicy, CapstoneGroupPolicy (including comment/attachment gates)',
    'app/Observers/ — Audit logging and notification observers',
    'app/Notifications/ — Status changed, comment posted, adviser assigned, revision requested',
    'app/Console/Commands/ — BackupDatabase, RestoreDatabase',
    'database/sql/ — Views, procedures, functions, triggers (standalone scripts)',
    'resources/views/ — Blade templates (layouts, dashboards, forms, reports, admin, analytics)',
    'resources/css/ — app.css (app), landing.css (public page)',
    'resources/js/ — app.js (authenticated), landing.js + hero3d.js (public)',
]
for d in dirs:
    wst2.add_paragraph(d, style='List Bullet')

wst2.add_page_break()

# 3. Functional Specification
add_heading_style(wst2, 1, '3. Functional Specification')
add_heading_style(wst2, 2, '3.1 User Roles')
roles = [
    ['Role', 'Capabilities'],
    ['Student', 'Draft/edit proposal, live similarity preview, attach files, comment, submit within the term window (triggers duplicate check), view own matches and notifications'],
    ['Adviser', 'View assigned advisees, open proposals for review, start review (status → under_review), comment and leave private notes'],
    ['Chair', 'Full review queue with filters, approve/reject/revision with notes, assign advisers, run reports and analytics, comment'],
    ['Admin (operator)', 'Manage accounts, terms and submission windows, reference data and faculty capacity; inspect audit log and system health; run backups. Cannot decide proposals or assign advisers.'],
]
add_table(wst2, ['Role', 'Capabilities'], roles[1:])
wst2.add_paragraph()

add_heading_style(wst2, 2, '3.2 Proposal Lifecycle')
add_styled_paragraph(wst2, 
    'The proposal status graph is enforced by both the ProposalStateMachine (application) '
    'and trg_proposals_status_guard (database trigger):')
lifecycle = [
    ['From', 'To', 'Actor', 'Conditions'],
    ['draft', 'submitted', 'Student / Chair', 'Duplicate check passes (score < 0.70)'],
    ['submitted', 'under_review', 'Adviser / Chair', '—'],
    ['under_review', 'approved', 'Chair', 'Notes optional'],
    ['under_review', 'rejected', 'Chair', 'Notes required'],
    ['under_review', 'revision', 'Chair', 'Notes required'],
    ['revision', 'submitted', 'Student', 'Version increments; duplicate check re-runs'],
    ['approved', '(final)', '—', 'No outgoing transitions'],
    ['rejected', '(final)', '—', 'No outgoing transitions'],
]
add_table(wst2, ['From', 'To', 'Actor', 'Conditions'], lifecycle[1:])
wst2.add_paragraph()

add_heading_style(wst2, 2, '3.3 Similarity Algorithms')
add_styled_paragraph(wst2, 
    'Three algorithms run on every submission. The highest score determines the verdict. '
    'All scores are stored (not recomputed) so the chair sees the exact figure at decision time.')
algos = [
    ['Algorithm', 'Method', 'Threshold Behavior', 'Strength'],
    ['Jaccard (default)', 'Distinct word intersection ÷ union', 'Block ≥ 0.70, Warn ≥ 0.45', 'Fast, explainable, ignores repeated words'],
    ['Trigram', 'Character 3-gram intersection ÷ union', 'Block ≥ 0.70, Warn ≥ 0.45', 'Catches misspellings, word variants (profiling/profile)'],
    ['Keyword Overlap', 'Term-frequency weighted Jaccard', 'Block ≥ 0.70, Warn ≥ 0.45', 'Repetition counts; two titles repeating "system" score higher'],
]
add_table(wst2, ['Algorithm', 'Method', 'Threshold Behavior', 'Strength'], algos[1:])
wst2.add_paragraph()

add_heading_style(wst2, 2, '3.4 Adviser Load Balancing')
add_styled_paragraph(wst2, 
    'Each faculty profile declares max_advisees (default 5). The chair assigns groups '
    'from the adviser load board. Two enforcement layers prevent overload:')
bullets = [
    'Application guard in AdviserRepository::assign() throws AdviserAtCapacityException',
    'Database trigger trg_assignments_capacity_guard on adviser_assignments signals SQLSTATE 45000 when active groups ≥ max_advisees',
    'An explicit Chair override (is_override = 1) is allowed through and recorded on the assignment row',
    'Completed groups (status = completed) do not count toward capacity',
    'v_adviser_load view provides real-time utilisation_pct for the dashboard',
]
for b in bullets:
    wst2.add_paragraph(b, style='List Bullet')
wst2.add_paragraph()

add_heading_style(wst2, 2, '3.5 External Enrichment (OpenAlex)')
add_styled_paragraph(wst2, 
    'On proposal submission, the OpenAlexClient queries openalex.org (free, no key) '
    'for the top 5 related scholarly works. Results are stored in proposals.external_enrichment '
    'as JSON. Failures are swallowed — enrichment never blocks submission.')

wst2.add_page_break()
add_heading_style(wst2, 2, '3.6 Operator Console (Admin)')
add_styled_paragraph(wst2,
    'The admin console is reachable at /admin and is gated by the role:admin middleware. '
    'It keeps the platform running without giving IT staff academic authority.')
admin_modules = [
    ['Module', 'Capabilities', 'Guard Rails'],
    ['Users', 'Create accounts, edit profiles, deactivate/reactivate, reset passwords, change roles', 'No self-deactivation or self-demotion; the last active admin cannot be removed; accounts are deactivated, never hard-deleted'],
    ['Terms', 'Create and edit academic terms, activate one term, set the submission window', 'Exactly one active term (generated-column unique index); activation is blocked while proposals in another term are under review; the active term or a term with proposals cannot be deleted'],
    ['Reference data', 'Departments, programs and specializations', 'Rows still referenced by profiles or groups cannot be deleted'],
    ['Faculty', 'Academic rank, max_advisees, specialization tags', 'Capacity is enforced again when an adviser is assigned'],
    ['Audit', 'Filter by actor, action, entity and date; inspect old/new JSON; export CSV', 'Read-only; no edit or delete route exists'],
    ['System', 'Failed jobs, backup inventory, table row counts, database size, migration status, on-demand backup', 'Admin-only; backup runs the same command as the scheduler'],
]
add_table(wst2, ['Module', 'Capabilities', 'Guard Rails'], admin_modules[1:])
wst2.add_paragraph()

wst2.add_page_break()
add_heading_style(wst2, 2, '3.7 Review Collaboration and Notifications')
add_styled_paragraph(wst2,
    'Each proposal has a threaded comment stream. Comments carry a parent_id for replies, '
    'an edited_at marker, and an is_private flag. Private notes are visible only to the '
    'Chair and the assigned Adviser; students never see them. Authors may edit or delete '
    'their own comments, while the Chair may moderate any comment. Every comment is '
    'policy-checked before it is written.')
notifications = [
    ['Notification', 'Recipient', 'Trigger'],
    ['ProposalStatusChanged', 'Student and assigned Adviser', 'Chair approves, rejects or requests revision'],
    ['ProposalCommentPosted', 'Other participants on the thread', 'A comment or reply is posted'],
    ['ProposalAssigned', 'Adviser', 'Chair assigns the group to the adviser'],
    ['RevisionRequested', 'Student', 'Chair requests a revision with notes'],
]
add_table(wst2, ['Notification', 'Recipient', 'Trigger'], notifications[1:])
add_styled_paragraph(wst2,
    'Notifications are delivered in-app: a bell in the top bar shows the unread count and '
    'links to /notifications, where items can be marked read individually or all at once. '
    'No email transport is configured, so notifications never depend on an external service.')

add_heading_style(wst2, 2, '3.8 Submission Windows and Attachments')
add_styled_paragraph(wst2,
    'Each academic term may declare submission_opens_at and submission_closes_at. The '
    'student submit action checks the window server-side before the state machine runs, so '
    'a crafted request cannot bypass a closed window. When no window is configured the '
    'system refuses submission and explains why, rather than silently accepting it.')
attachment_rules = [
    ['Rule', 'Implementation'],
    ['Versioning', 'A per-proposal version number, with UNIQUE(proposal_id, version) so two uploads cannot claim the same slot'],
    ['Size limit', '10 MB per file, rejected before storage'],
    ['Type checking', 'Server-side MIME sniffing of the file contents, not the client-supplied extension'],
    ['Integrity', 'SHA-256 checksum stored on upload and re-verified before download'],
    ['Storage', 'Private disk outside the web root; downloads stream through a policy-checked controller'],
    ['Authorization', 'Only users who may view the proposal may list or download its attachments; upload and delete are separately gated'],
]
add_table(wst2, ['Rule', 'Implementation'], attachment_rules[1:])
wst2.add_paragraph()

wst2.add_page_break()
add_heading_style(wst2, 2, '3.9 Department Analytics')
add_styled_paragraph(wst2,
    'The Chair analytics screen (/chair/analytics) summarises one term at a time and can be '
    'switched with a term selector. It is read-only and is built from database views rather '
    'than ad-hoc table scans, so the same definitions back the reports and the API.')
analytics = [
    ['Panel', 'Question Answered', 'Source'],
    ['Approval funnel', 'How many proposals are pending, approved, rejected or in revision?', 'v_term_funnel'],
    ['Median time to decision', 'How long does a decision take, in days?', 'v_proposal_decision_times (window-function median)'],
    ['Similarity distribution', 'How many matches fall in the clear, warn and block bands?', 'v_similarity_distribution'],
    ['Adviser workload', 'Who is at capacity and who has room?', 'v_adviser_workload'],
]
add_table(wst2, ['Panel', 'Question Answered', 'Source'], analytics[1:])
wst2.add_paragraph()

wst2.add_page_break()

# 4. API Specification
add_heading_style(wst2, 1, '4. API Specification')
add_heading_style(wst2, 2, '4.1 Authentication')
add_styled_paragraph(wst2, 'Sanctum personal access tokens. Exchange email/password for a token:')
add_styled_paragraph(wst2, 
    'POST /api/auth/token\n'
    '  { "email": "...", "password": "...", "device_name": "optional" }\n'
    '→ 201 { "token": "...", "token_type": "Bearer", "user": {...} }', 
    size=10)
add_styled_paragraph(wst2, 
    'DELETE /api/auth/token (authenticated) → 200 { "message": "Token revoked." }', 
    size=10)
wst2.add_paragraph()

add_heading_style(wst2, 2, '4.2 Proposal Endpoints')
api_rows = [
    ['Method', 'Endpoint', 'Description', 'Status Codes'],
    ['GET', '/api/proposals', 'Paginated list with filters (status, search, specialization_id, term_id)', '200'],
    ['GET', '/api/proposals/{id}', 'Single proposal with matches and enrichment', '200, 403, 404'],
    ['POST', '/api/proposals', 'Create draft (requires group_id, title, abstract, specialization_id)', '201, 422, 403'],
    ['PUT', '/api/proposals/{id}', 'Update draft (only if editable)', '200, 403, 422'],
    ['POST', '/api/proposals/{id}/submit', 'Submit for review (duplicate check runs)', '200, 409, 422'],
    ['POST', '/api/similarity/preview', 'Live duplicate check against archive', '200, 422'],
    ['GET', '/api/queue/status', 'Chair queue poll (pending count, oldest items, adviser load)', '200, 403'],
    ['GET', '/api/user', 'Authenticated user profile and role', '200, 401'],
]
add_table(wst2, ['Method', 'Endpoint', 'Description', 'Status Codes'], api_rows[1:])
wst2.add_paragraph()

wst2.add_page_break()
add_heading_style(wst2, 2, '4.3 Error Response Format')
add_styled_paragraph(wst2, 
    'All errors return JSON with a consistent shape:', size=10)
add_styled_paragraph(wst2, 
    '{\n'
    '  "message": "Human-readable description",\n'
    '  "errors": { "field": ["Validation message"] }  // 422 only\n'
    '}', size=10)
wst2.add_paragraph()

# 5. Security
add_heading_style(wst2, 1, '5. Security')
add_heading_style(wst2, 2, '5.1 Authentication & Authorization')
sec_rows = [
    ['Measure', 'Implementation'],
    ['Password hashing', 'bcrypt (Laravel default, configurable rounds)'],
    ['Session cookies', 'HttpOnly, Secure (in prod), SameSite=Lax, encrypted'],
    ['Remember token', 'Hashed in DB, 5-year expiry'],
    ['Rate limiting', 'Login: 5/min per email+IP; Similarity preview: 30/min per user/IP; API: 60/min'],
    ['CSRF', 'Per-session token on all state-changing forms'],
    ['Policies', 'ProposalPolicy, CapstoneGroupPolicy — ownership, role separation, comment and attachment gates'],
    ['Admin guard rails', 'No self-deactivation or self-demotion; last active admin cannot be removed; role changes are audited at both application and database level'],
    ['Attachment handling', 'Private disk, 10 MB cap, server-side MIME sniffing, SHA-256 verification on download, policy-checked streaming'],
    ['Audit integrity', 'Append-only audit_logs; admin export is read-only; role changes also captured by trg_users_role_audit'],
    ['Deactivation', 'Inactive accounts are masked at login and cannot authenticate; no hard delete of user rows'],
]
add_table(wst2, ['Measure', 'Implementation'], sec_rows[1:])
wst2.add_paragraph()

add_heading_style(wst2, 2, '5.2 HTTP Security Headers (SecurityHeaders Middleware)')
headers = [
    ['Header', 'Value'],
    ['Content-Security-Policy', "default-src 'self'; script-src 'self' 'nonce-<per response>'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; upgrade-insecure-requests"],
    ['X-Frame-Options', 'DENY'],
    ['X-Content-Type-Options', 'nosniff'],
    ['Referrer-Policy', 'strict-origin-when-cross-origin'],
    ['Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()'],
    ['Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload (production only)'],
    ['Cross-Origin-Opener-Policy', 'same-origin'],
    ['Cross-Origin-Resource-Policy', 'same-origin'],
    ['Cross-Origin-Embedder-Policy', 'require-corp'],
]
add_table(wst2, ['Header', 'Value'], headers[1:],
          col_widths=[1.80, 4.70], font_size=8.5)
add_styled_paragraph(wst2,
    'Inline scripts execute only when they carry the nonce generated for that '
    'response. Inline styles stay allowed because load and funnel bars set '
    'computed widths, and the printable reports embed their own stylesheet. '
    'In local development the Vite origin is added to script, style, font and '
    'connect sources, and COEP is omitted so the dev server assets load.',
    size=9.5)
wst2.add_paragraph()

add_heading_style(wst2, 2, '5.3 Database Privilege Separation')
add_styled_paragraph(wst2, 'Three MySQL users with minimal required grants:')
priv_rows = [
    ['User', 'Grants'],
    ['thesishub_app', 'SELECT, INSERT, UPDATE, DELETE on thesishub.* (no DDL, no TRIGGER)'],
    ['thesishub_admin', 'ALL PRIVILEGES on thesishub.* (migrations, backup, restore)'],
    ['thesishub_report', 'SELECT on the ten reporting/analytics views (load, workload, eligible advisers, review queue, duplicates, term funnel, term activity, decision times, similarity distribution, admin user overview)'],
]
add_table(wst2, ['User', 'Grants'], priv_rows[1:])
wst2.add_paragraph()

wst2.add_page_break()

# 6. Testing
add_heading_style(wst2, 1, '6. Testing')
add_heading_style(wst2, 2, '6.1 Test Suite Overview')
add_styled_paragraph(wst2, 
    'All tests run against a dedicated MySQL schema (thesishub_test) using the '
    'mysql_admin connection. SQLite is not used because the schema includes '
    'generated columns, FULLTEXT indexes, CHECK constraints, triggers, and stored '
    'routines that SQLite cannot execute.')
test_rows = [
    ['Test Class', 'Tests', 'Focus'],
    ['TextNormalizerTest', '9', 'Stopword removal, tokenization, normalization edge cases'],
    ['SimilarityStrategiesTest', '7', 'Jaccard, Trigram, KeywordOverlap behavior on known inputs'],
    ['ProposalStateMachineTest', '8', 'Lifecycle transitions, duplicate block, audit, trigger'],
    ['AuthenticationTest', '8', 'Login, logout, throttle, disabled account handling'],
    ['ProposalAuthorizationTest', '9', 'Ownership + role gates on policies and HTTP endpoints'],
    ['AnalyticsTest', '3', 'Analytics views, portable median, chair-only access'],
    ['AdviserCapacityTest', '3', 'Capacity guard, explicit override, completed-group slot release'],
    ['ExampleTest', '1', 'Framework smoke test'],
]
add_table(wst2, ['Test Class', 'Tests', 'Focus'], test_rows[1:])
add_styled_paragraph(wst2, 'Total: 48 tests, 137 assertions — all passing.', bold=True)
wst2.add_paragraph()

# 7. Deployment & Operations
add_heading_style(wst2, 1, '7. Deployment & Operations')
add_heading_style(wst2, 2, '7.1 Requirements')
reqs = [
    'PHP 8.2+ (8.4 recommended) with pdo_mysql, mbstring, json, openssl, zip, gd, intl',
    'MySQL 8.0+ (log_bin_trust_function_creators = 1 for triggers/functions)',
    'Composer 2.x',
    'Node 18+ / npm (for Vite asset build)',
    'Redis (optional, for cache/session/queue)',
]
for r in reqs:
    wst2.add_paragraph(r, style='List Bullet')
wst2.add_paragraph()

add_heading_style(wst2, 2, '7.2 Backup & Restore')
add_styled_paragraph(wst2, 
    'php artisan db:backup        # Creates timestamped .sql.gz in storage/app/backups/\n'
    'php artisan db:restore latest --force  # Restores latest backup (drops/recreates DB)')
wst2.add_paragraph()
add_styled_paragraph(wst2, 
    'Scheduled via bootstrap/app.php: daily 02:30 backup, weekly Monday 03:00 prune (keep 14).')
wst2.add_paragraph()

add_heading_style(wst2, 2, '7.3 Scheduled Jobs')
jobs = [
    ['Job', 'Schedule', 'Description'],
    ['BackupDatabase', 'Daily 02:30', 'mysqldump with routines/triggers/events → gzip'],
    ['Backup prune', 'Weekly Mon 03:00', 'Delete backups older than 14 days'],
]
add_table(wst2, ['Job', 'Schedule', 'Description'], jobs[1:])
wst2.add_paragraph()

add_heading_style(wst2, 2, '7.4 Submission Windows')
add_styled_paragraph(wst2,
    'Submission windows are data, not code. An administrator sets submission_opens_at and '
    'submission_closes_at on the active term under Admin → Terms. The student submit action '
    'reads the window through AcademicTerm::isSubmissionOpen() and returns a human-readable '
    'reason when the window is closed. Seeded terms open on the term start date and close at '
    '23:59 on the term end date; the active 2026-2027 first-semester term is therefore open '
    'during the defense period.')
wst2.add_paragraph()

# 8. Appendix
add_heading_style(wst2, 1, '8. Appendix')
add_heading_style(wst2, 2, '8.1 Configuration Reference')
configs = [
    ['File', 'Key Variables'],
    ['.env', 'DB_*, SESSION_*, THESIS_BLOCK_THRESHOLD (0.70), THESIS_WARN_THRESHOLD (0.45), OPENALEX_*'],
    ['config/thesishub.php', 'block_threshold, warn_threshold, candidate_limit, default_algorithm, stopwords'],
    ['config/database.php', 'mysql, mysql_admin, mysql_report connections + slow_query_threshold'],
    ['config/cache.php', 'default store (redis→database), prefix'],
    ['config/sanctum.php', 'token expiration, prefix'],
]
add_table(wst2, ['File', 'Key Variables'], configs[1:])
wst2.add_paragraph()

add_heading_style(wst2, 2, '8.2 Known Limitations & Future Work')
limits = [
    'OpenAlex rate limits (courtesy email recommended); graceful degradation implemented',
    'Trigram algorithm is O(n²) on title length; acceptable at ≤255 chars',
    'No real-time WebSocket updates; chair queue uses 15s polling',
    'Notifications are in-app only; no email transport is configured',
    'Attachments are stored on the local private disk; object storage is not configured',
    'Analytics are computed on read from views; appropriate at department scale, not a warehouse',
    'The database-level role trigger cannot know the acting administrator, so it records the affected user; the application AuditLogger records the actor',
    'Single-tenant; multi-department would require tenant_id on all tables',
    'PDF reports use DomPDF (limited CSS support); complex tables may render imperfectly',
]
for l in limits:
    wst2.add_paragraph(l, style='List Bullet')

# Save WST2
wst2_path = os.path.join(OUTPUT_DIR, 'WST2_Documentation.docx')
wst2.save(wst2_path)
rebrand_ooxml_fonts(wst2_path)
print(f"Saved: {wst2_path}")

# =====================================================================
# ADS DOCUMENTATION
# =====================================================================

print("Generating ADS_Documentation.docx...")

ads = Document()
apply_brand_typography(ads)

# Title page
for _ in range(4):
    ads.add_paragraph()

title = ads.add_paragraph()
title.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = title.add_run('ThesisHub')
run.font.size = Pt(36)
run.bold = True
run.font.name = FONT_SANS
run.font.color.rgb = RGBColor(0x07, 0x3C, 0x73)

subtitle = ads.add_paragraph()
subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = subtitle.add_run('Advanced Database Systems Documentation')
run.font.size = Pt(18)
run.font.name = FONT_SANS
run.font.color.rgb = RGBColor(0x07, 0x3C, 0x73)

ads.add_paragraph()
ads.add_paragraph()

meta = ads.add_paragraph()
meta.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = meta.add_run('ADS Course Requirement\nCollege of Computer Studies')
run.font.size = Pt(14)

ads.add_paragraph()
meta2 = ads.add_paragraph()
meta2.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = meta2.add_run(f'Generated: {datetime.date.today().strftime("%B %d, %Y")}')
run.font.size = Pt(12)

ads.add_page_break()

# 1. Database Design
add_heading_style(ads, 1, '1. Database Design')
add_heading_style(ads, 2, '1.1 Entity-Relationship Diagram')
add_styled_paragraph(ads, 
    '[DIAGRAM: Entity-relationship diagram. The schema comprises 18 domain tables plus '
    'Laravel support tables. Key entities: users, student_profiles, faculty_profiles, '
    'capstone_groups, group_members, proposals, proposal_tokens, similarity_matches, '
    'adviser_assignments, audit_logs, academic_terms, departments, programs, '
    'specializations, faculty_specializations, proposal_comments, proposal_attachments, '
    'notifications, and personal_access_tokens. Cardinalities: one user to one student or '
    'faculty profile; one term to many groups; one group to many proposals across revisions; '
    'one proposal to many tokens, matches, comments and attachments; one faculty member to '
    'many assignments and specializations.]')
ads.add_paragraph()

add_heading_style(ads, 2, '1.2 Relational Schema (3NF)')
add_styled_paragraph(ads, 
    'All tables are in Third Normal Form: every non-key attribute depends on the key, '
    'the whole key, and nothing but the key. No transitive dependencies. '
    'Generated columns (leader_term_key, active_group_id, active_flag) and check constraints '
    '(similarity_score 0-1, match score 0-1, proposal_id ≠ matched_proposal_id, '
    'max_advisees 1-20, proficiency 1-5) enforce domain integrity at the database level. '
    'Foreign-key delete rules are deliberate: proposals cascade from groups, comments and '
    'attachments cascade from proposals, while academic reference rows are RESTRICTed.')
ads.add_paragraph()

schema_rows = [
    ['Table', 'PK', 'Foreign Keys', 'Key Constraints', 'Indexes'],
    ['users', 'id', '—', 'email UNIQUE; role ENUM(student, adviser, chair, admin)', 'email'],
    ['student_profiles', 'id', 'user_id→users (CASCADE); program_id→programs (RESTRICT)', 'student_number UNIQUE; user_id UNIQUE', '(program_id, year_level)'],
    ['faculty_profiles', 'id', 'user_id→users (CASCADE); department_id→departments (RESTRICT)', 'employee_number UNIQUE; user_id UNIQUE; CHECK max_advisees 1-20', 'department_id'],
    ['capstone_groups', 'id', 'academic_term_id; program_id; leader_student_id; adviser_id', 'UNIQUE(academic_term_id, code); leader_term_key GENERATED UNIQUE', '(adviser_id, status); leader_student_id'],
    ['group_members', 'id', 'group_id→capstone_groups (CASCADE); student_profile_id→student_profiles (CASCADE)', 'UNIQUE(group_id, student_profile_id)', 'student_profile_id'],
    ['proposals', 'id', 'group_id (CASCADE); specialization_id; decided_by; parent_id (RESTRICT)', 'CHECK similarity_score NULL or 0-1', '(status, submitted_at); group_id; FULLTEXT(title, abstract)'],
    ['proposal_tokens', '(proposal_id, token)', 'proposal_id→proposals (CASCADE)', 'PK(proposal_id, token)', 'token'],
    ['similarity_matches', 'id', 'proposal_id (CASCADE); matched_proposal_id (CASCADE)', 'UNIQUE(proposal_id, matched_proposal_id, algorithm); CHECK score 0-1; CHECK proposal_id ≠ matched_proposal_id', '(proposal_id, score)'],
    ['adviser_assignments', 'id', 'group_id (CASCADE); faculty_profile_id (RESTRICT); assigned_by (SET NULL)', 'active_group_id GENERATED UNIQUE — one active assignment per group', '(group_id, ended_at); (faculty_profile_id, ended_at)'],
    ['audit_logs', 'id', 'user_id→users (SET NULL)', 'append-only; JSON old/new values', '(entity_type, entity_id); created_at'],
    ['academic_terms', 'id', '—', 'active_flag GENERATED UNIQUE — one active term; submission window timestamps', 'is_active'],
    ['departments', 'id', '—', 'code UNIQUE', '—'],
    ['programs', 'id', 'department_id→departments (RESTRICT)', '—', 'department_id'],
    ['specializations', 'id', 'department_id→departments (RESTRICT)', '—', 'department_id'],
    ['faculty_specializations', 'id', 'faculty_profile_id (CASCADE); specialization_id (CASCADE)', 'UNIQUE(faculty_profile_id, specialization_id); CHECK proficiency 1-5', 'specialization_id'],
    ['proposal_comments', 'id', 'proposal_id (CASCADE); user_id (SET NULL); parent_id→proposal_comments (SET NULL)', 'threaded via parent_id; is_private flag; edited_at marker', '(proposal_id, created_at); parent_id'],
    ['proposal_attachments', 'id', 'proposal_id (CASCADE); uploaded_by (SET NULL)', 'UNIQUE(proposal_id, version); SHA-256 checksum', 'proposal_id'],
    ['notifications', 'id (UUID)', 'notifiable morph (type, id)', 'read_at nullable', '(notifiable_type, notifiable_id)'],
]
schema_table_rows = [
    [row[0] if row[1] == '—' else f'{row[0]}\n{row[1]}',
     row[2], row[3], row[4]]
    for row in schema_rows[1:]
]
add_table(ads, ['Table (PK)', 'Foreign Keys', 'Key Constraints', 'Indexes'], schema_table_rows,
          col_widths=[1.55, 1.70, 1.95, 1.30], font_size=8.5)
ads.add_paragraph()

# 2. Views
add_heading_style(ads, 1, '2. Database Views (10)')
views = [
    ['View', 'Business Question', 'Key Columns'],
    ['v_adviser_load', 'Who is overloaded? Who has room?', 'faculty_profile_id, adviser_name, adviser_email, department_code, max_advisees, active_groups, slots_remaining, utilisation_pct'],
    ['v_adviser_workload', 'What is each adviser carrying, including specializations?', 'faculty_profile_id, adviser_name, academic_rank, max_advisees, current_load, slots_remaining, utilisation_pct, specializations'],
    ['v_eligible_advisers', 'Who can take another group?', 'faculty_profile_id, adviser_name, department_code, max_advisees, active_groups, slots_remaining'],
    ['v_proposal_review_queue', 'What is waiting for a decision?', 'proposal_id, title, status, version, submitted_at, days_waiting, group_code, program_code, leader_name, similarity_score, top_match_score'],
    ['v_title_duplicates', 'Which titles collide?', 'match_id, algorithm, score, proposal_a_id, title_a, proposal_b_id, title_b, group_a, group_b, term_a, term_b'],
    ['v_term_funnel', 'How is each program progressing this term?', 'term_id, school_year, semester, program_code, total_proposals, submitted, under_review, approved, rejected, revision, approval_rate, avg_decision_days'],
    ['v_term_activity', 'What is happening in each term?', 'term_id, school_year, semester, is_active, total_groups, active_groups, assigned_groups, total_proposals, draft_proposals, pending_proposals, approved_proposals, rejected_proposals, revision_proposals'],
    ['v_proposal_decision_times', 'How long did each decision take?', 'proposal_id, group_id, status, submitted_at, decided_at, decided_by, decider_name, decider_role, days_to_decision, outcome'],
    ['v_similarity_distribution', 'How many matches fall in each verdict band?', 'verdict (clear/warn/block), count, avg_score, min_score, max_score'],
    ['v_admin_user_overview', 'What is the state of each account?', 'id, name, email, role, is_active, last_login_at, program_code, department_code, employee_number, academic_rank, max_advisees, current_advisees, slots_remaining'],
]
add_table(ads, ['View', 'Business Question', 'Key Columns'], views[1:],
          col_widths=[1.25, 1.65, 3.60], font_size=8.5)
ads.add_paragraph()

# 3. Stored Procedures & Functions
ads.add_page_break()
add_heading_style(ads, 1, '3. Stored Procedures & Functions (4)')
procs = [
    ['Object', 'Signature', 'Type', 'Purpose'],
    ['fn_utilisation_pct', '(p_active INT, p_max INT) → DECIMAL(6,2)', 'Function', 'Utilisation percentage with division-by-zero protection; used by v_adviser_load'],
    ['sp_assign_adviser', '(p_group_id, p_faculty_id, p_actor_id, p_reason)', 'Procedure', 'Transactional assignment: locks the faculty row, checks capacity excluding the group itself, closes the previous assignment, inserts the new one, updates the group and writes an audit row. An EXIT HANDLER rolls back and re-signals on any error.'],
    ['sp_find_similar_titles', '(p_proposal_id, p_limit)', 'Procedure', 'CTE-based Jaccard ranking of the most similar titles for one proposal, ordered by score'],
    ['sp_term_activity', '(p_term_id)', 'Procedure', 'Term summary: groups, proposals by status, average days to decision, and the submission window'],
]
add_table(ads, ['Object', 'Signature', 'Type', 'Purpose'], procs[1:],
          col_widths=[1.45, 1.55, 0.95, 2.55], font_size=8.5)
ads.add_paragraph()

add_heading_style(ads, 1, '4. Triggers (5)')
triggers = [
    ['Trigger', 'Table', 'Timing', 'Event', 'Purpose'],
    ['trg_proposals_status_guard', 'proposals', 'BEFORE', 'UPDATE', 'Rejects any status transition outside the declared graph (draft→submitted→under_review→approved/rejected/revision→submitted)'],
    ['trg_groups_status_guard', 'capstone_groups', 'BEFORE', 'UPDATE', 'Allows only forming→active, forming→completed and active→completed'],
    ['trg_assignments_capacity_guard', 'adviser_assignments', 'BEFORE', 'INSERT', 'Signals SQLSTATE 45000 when the adviser already has max_advisees active assignments'],
    ['trg_matches_audit', 'similarity_matches', 'AFTER', 'INSERT', 'Writes an audit row when a stored match scores 0.85 or higher'],
    ['trg_users_role_audit', 'users', 'AFTER', 'UPDATE', 'Writes an audit row whenever a user role changes'],
]
trigger_rows = [[r[0], r[1], f'{r[2]} {r[3]}', r[4]] for r in triggers[1:]]
add_table(ads, ['Trigger', 'Table', 'Fires', 'Purpose'], trigger_rows,
          col_widths=[2.30, 1.30, 0.75, 2.15], font_size=7.5)
ads.add_paragraph()

# 5. Transactions with Rollback
ads.add_page_break()
add_heading_style(ads, 1, '5. Transactions with Rollback')
add_styled_paragraph(ads, 
    'AdviserRepository::assign() wraps the entire assignment in DB::transaction():')
add_styled_paragraph(ads, 
    '1. Close existing active assignment for the group (UPDATE adviser_assignments SET ended_at = now())\n'
    '2. Check capacity (SELECT COUNT(*) WHERE ended_at IS NULL)\n'
    '3. If over capacity and not override → throw AdviserAtCapacityException (rolls back)\n'
    '4. Insert new adviser_assignments row\n'
    '5. Update capstone_groups.adviser_id\n'
    'Any exception rolls back all changes; the trigger trg_assignments_capacity_guard '
    'provides a second line of defense if the application guard is bypassed.', size=10)
ads.add_paragraph()
add_styled_paragraph(ads,
    'The same operation is available as sp_assign_adviser() for callers outside the '
    'application. It declares an EXIT HANDLER FOR SQLEXCEPTION that issues ROLLBACK and '
    'RESIGNAL, locks the faculty row with SELECT ... FOR UPDATE, excludes the group being '
    'reassigned from its own capacity count, and commits only after the new assignment, '
    'the group update and the audit row all succeed. A failed call therefore leaves no '
    'half-assigned group behind.')
ads.add_paragraph()
add_styled_paragraph(ads,
    'Term activation is also transactional: TermManager::activate() first checks for open '
    'proposals in other terms, then deactivates every term and activates the chosen one in '
    'one DB::transaction(). If the check fails, the RuntimeException rolls back before any '
    'term is touched, so the department can never end up with zero active terms.')
ads.add_paragraph()

# 6. Role-Based Privileges
add_heading_style(ads, 1, '6. Role-Based Database Privileges')
privs = [
    ['User', 'Host', 'Grants'],
    ['thesishub_app', 'localhost', 'SELECT, INSERT, UPDATE, DELETE, EXECUTE on thesishub.* (no CREATE/ALTER/DROP/TRIGGER)'],
    ['thesishub_admin', 'localhost', 'ALL PRIVILEGES on thesishub.* (migrations, backup, restore)'],
    ['thesishub_report', 'localhost', 'SELECT on the ten reporting views only — no base tables, no writes'],
]
add_table(ads, ['User', 'Host', 'Grants'], privs[1:],
          col_widths=[1.50, 1.00, 4.00])
ads.add_paragraph()

# 7. Seed Data
ads.add_page_break()
add_heading_style(ads, 1, '7. Seed Data')
seed_rows = [
    ['Entity', 'Count', 'Notes'],
    ['users', '171', '1 chair, 8 advisers, 160 students, 2 administrators'],
    ['student_profiles', '160', '160 students across 3 programs'],
    ['faculty_profiles', '8', 'Capacities 3–8; tagged specializations'],
    ['academic_terms', '16', '8 school years × 2 semesters (1 active); submission windows set'],
    ['departments', '1', 'CCS — College of Computer Studies'],
    ['programs', '3', 'BSIT, BSCS, BSIS'],
    ['specializations', '4', 'Web & Mobile, Data Science, Networks, Info Mgmt'],
    ['capstone_groups', '188', '20 live term + 168 archive'],
    ['proposals', '188', '175 approved, 9 under_review, 2 draft, 1 submitted, 1 revision'],
    ['proposal_tokens', '995', 'Normalized tokens per title'],
    ['similarity_matches', '22', 'Archive-archive + live-archive matches'],
    ['adviser_assignments', '17', 'Live term assignments'],
    ['proposal_comments', '0', 'Created at runtime; a fresh seed starts empty'],
    ['proposal_attachments', '0', 'Created at runtime; files live on the private disk'],
    ['notifications', '0', 'Created at runtime by the four notification classes'],
]
add_table(ads, ['Entity', 'Count', 'Notes'], seed_rows[1:],
          col_widths=[1.60, 0.60, 4.30], font_size=8.5)
ads.add_paragraph()

# 8. Backup/Restore Note
add_heading_style(ads, 1, '8. Backup & Restore')
add_styled_paragraph(ads, 
    'Backup: php artisan db:backup → mysqldump with --routines --triggers --events --single-transaction, '
    'gzipped via PHP gzencode, stored in storage/app/backups/thesishub_YYYYMMDD_HHMMSS.sql.gz. '
    'Latest copy at latest.sql.gz.')
ads.add_paragraph()
add_styled_paragraph(ads, 
    'Restore: php artisan db:restore latest --force --connection=mysql_admin → '
    'DROP DATABASE → CREATE DATABASE → gunzip → mysql. '
    'Scheduled: daily 02:30, weekly prune (keep 14).')
ads.add_paragraph()

# 9. Reporting Queries (≥3)
ads.add_page_break()
add_heading_style(ads, 1, '9. Reporting Queries (≥3)')
report_rows = [
    ['#', 'Query', 'Source', 'Description'],
    ['1', 'Adviser utilisation', 'v_adviser_load', 'Active groups vs max_advisees, utilisation_pct, slots_remaining'],
    ['2', 'Adviser workload with specializations', 'v_adviser_workload', 'Rank, capacity, current load, utilisation and tagged specializations'],
    ['3', 'Proposal review queue age', 'v_proposal_review_queue', 'Submitted/under_review proposals ordered by days_waiting'],
    ['4', 'Duplicate title pairs', 'v_title_duplicates', 'All stored matches with algorithm, score and both titles'],
    ['5', 'Term funnel by program', 'v_term_funnel', 'Submitted, under_review, approved, rejected, revision, approval_rate, avg_decision_days'],
    ['6', 'Term activity snapshot', 'v_term_activity / sp_term_activity', 'Groups, proposals by status and average days to decision for one term'],
    ['7', 'Median time to decision', 'v_proposal_decision_times', 'ROW_NUMBER/COUNT window functions pick the middle decision(s); MySQL has no PERCENTILE_CONT'],
    ['8', 'Similarity distribution', 'v_similarity_distribution', 'Count, average, minimum and maximum score per clear/warn/block band'],
    ['9', 'Account overview', 'v_admin_user_overview', 'Role, active flag, last login, program/department, advisee load'],
    ['10', 'Mismatched adviser specializations', 'Custom query', 'Groups where the adviser’s specializations do not overlap the proposal track'],
]
add_table(ads, ['#', 'Query', 'Source', 'Description'], report_rows[1:],
          col_widths=[0.30, 1.50, 1.35, 3.35], font_size=8.0)

# Save ADS
ads_path = os.path.join(OUTPUT_DIR, 'ADS_Documentation.docx')
ads.save(ads_path)
rebrand_ooxml_fonts(ads_path)
print(f"Saved: {ads_path}")

# =====================================================================
# DEFENSE DECK (PPTX)
# =====================================================================

print("Generating Final_Presentation.pptx...")

from pptx import Presentation
from pptx.util import Inches, Pt, Emu
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.enum.shapes import MSO_SHAPE

prs = Presentation()
prs.slide_width = Inches(13.333)
prs.slide_height = Inches(7.5)

NAVY = RGBColor(0x07, 0x3C, 0x73)
AZURE = RGBColor(0x0B, 0x74, 0xD1)
WHITE = RGBColor(0xFF, 0xFF, 0xFF)
INK = RGBColor(0x16, 0x20, 0x2B)
INK_LIGHT = RGBColor(0x7C, 0x87, 0x94)
INK_MUTED = RGBColor(0x55, 0x5D, 0x6B)

def add_bg(slide, color):
    bg = slide.background
    fill = bg.fill
    fill.solid()
    fill.fore_color.rgb = color

def add_text_box(slide, left, top, width, height, text, font_size=18, bold=False, color=INK, alignment=PP_ALIGN.LEFT, font_name=FONT_SANS):
    txBox = slide.shapes.add_textbox(Inches(left), Inches(top), Inches(width), Inches(height))
    tf = txBox.text_frame
    tf.word_wrap = True
    p = tf.paragraphs[0]
    p.text = text
    p.font.size = Pt(font_size)
    p.font.bold = bold
    p.font.color.rgb = color
    p.font.name = font_name
    p.alignment = alignment
    return txBox

def add_bullet_slide(slide, left, top, width, height, items, font_size=16, color=INK, spacing=Pt(6)):
    txBox = slide.shapes.add_textbox(Inches(left), Inches(top), Inches(width), Inches(height))
    tf = txBox.text_frame
    tf.word_wrap = True
    first = True
    for item in items:
        # Continuation lines (leading spaces) sit under the bullet they belong
        # to; check-mark and icon lines already carry their own marker.
        stripped = item.lstrip()
        if not stripped:
            continue

        if first:
            p = tf.paragraphs[0]
            first = False
        else:
            p = tf.add_paragraph()

        is_sub = stripped != item
        has_own_marker = stripped[:1] in ('✅', '📄', '📊', '①', '②', '③', '④', '⑤')

        pPr = p._p.get_or_add_pPr()
        if is_sub:
            pPr.set('marL', '520700')
            pPr.set('indent', '0')
            p.text = stripped
        elif has_own_marker:
            pPr.set('marL', '228600')
            pPr.set('indent', '-228600')
            p.text = stripped
        else:
            pPr.set('marL', '260350')
            pPr.set('indent', '-260350')
            p.text = '•   ' + stripped

        p.font.size = Pt(font_size)
        p.font.color.rgb = color
        p.font.name = FONT_SANS
        p.space_after = spacing
        p.level = 0
    return txBox

def add_mono_block(slide, left, top, width, height, lines, font_size=15, color=NAVY):
    txBox = slide.shapes.add_textbox(Inches(left), Inches(top), Inches(width), Inches(height))
    tf = txBox.text_frame
    tf.word_wrap = False
    for i, line in enumerate(lines):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.text = line
        p.font.size = Pt(font_size)
        p.font.name = FONT_MONO
        p.font.color.rgb = color
        p.space_after = Pt(2)
    return txBox


# Navy accent bar helper
def add_accent_bar(slide, top=0, height=0.08):
    shape = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, 0, Inches(top), prs.slide_width, Inches(height))
    shape.fill.solid()
    shape.fill.fore_color.rgb = NAVY
    shape.line.fill.background()
    return shape

# =============================================
# SLIDE 1: Title
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])  # Blank
add_bg(slide, NAVY)
add_accent_bar(slide, 0, 0.15)

add_text_box(slide, 1, 1.5, 11, 1.5, 'ThesisHub', 48, True, WHITE, PP_ALIGN.CENTER)
add_text_box(slide, 1, 3.0, 11, 1.0, 'Capstone Title Vetting & Adviser Load Balancing', 28, False, RGBColor(0x7C, 0xC0, 0xF2), PP_ALIGN.CENTER)
add_text_box(slide, 1, 4.5, 11, 0.8, 'ITPE 130 (IPT2) · WST2 · ADS', 20, False, RGBColor(0xB9, 0xC9, 0xDB), PP_ALIGN.CENTER)
add_text_box(slide, 1, 5.5, 11, 0.5, 'College of Computer Studies', 16, False, INK_LIGHT, PP_ALIGN.CENTER)

# =============================================
# SLIDE 2: The Problem
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'The Problem', 36, True, NAVY)

items = [
    'Duplicate capstone titles slip through — students unknowingly replicate past work',
    'Adviser loads are uneven — some faculty overloaded, others underutilized',
    'Decisions lack traceability — who approved what, when, and why?',
    'No systematic archive comparison — "we\'ll catch it in the panel" is not a process',
]
add_bullet_slide(slide, 0.8, 1.5, 11.5, 4.5, items, 22, INK, Pt(16))

# =============================================
# SLIDE 3: Solution Overview
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'ThesisHub: Three Guarantees', 36, True, NAVY)

guarantees = [
    ('🔍 Duplicate Detection', 'Three algorithms (Jaccard, Trigram, Keyword Overlap) run on every submit. Block ≥ 70%, warn ≥ 45%. Score stored, not recomputed.'),
    ('⚖️ Load Balancing', 'Adviser capacity declared upfront. Chair assigns from live load board. DB trigger enforces limit even if UI bypassed.'),
    ('📜 Attributable Decisions', 'Draft → Submitted → Under Review → Approved/Rejected/Revision. Every transition validated, timestamped, logged with actor.'),
]
y = 1.4
for title, desc in guarantees:
    add_text_box(slide, 0.8, y, 11.5, 0.5, title, 24, True, NAVY)
    add_text_box(slide, 0.8, y + 0.55, 11.5, 1.0, desc, 18, False, INK)
    y += 1.7

# =============================================
# SLIDE 4: Architecture
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'Architecture', 36, True, NAVY)

arch_items = [
    'Laravel 13 (PHP 8.4) + MySQL 8.0 — no external CDN, fonts bundled',
    'Three DB connections: app (DML), admin (DDL), report (SELECT on views)',
    'Blade + vanilla JS + custom CSS (IBM Plex Sans/Mono)',
    'Design Patterns: Strategy (similarity), Repository (queries), Observer (audit/notifications), State Machine (lifecycle)',
    'REST API (Sanctum) mirrors web UI — same policies, same state machine',
    'Admin console for accounts, terms, reference data, audit and backups',
    'Comments, in-app notifications and versioned attachments',
    'OpenAlex enrichment on submit (free, no key, graceful degradation)',
]
add_bullet_slide(slide, 0.8, 1.4, 11.5, 4.5, arch_items, 20, INK, Pt(12))

# =============================================
# SLIDE 5: Database Design (ADS)
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'Database Design — ADS Compliance', 36, True, NAVY)

db_items = [
    '✅ 3NF schema — 18 domain tables + Laravel support tables',
    '✅ Keys & constraints — PK, FK, UNIQUE, CHECK (score 0–1, proposal_id ≠ matched_proposal_id, max_advisees 1–20)',
    '✅ Indexes — composite (status, submitted_at), FULLTEXT (title, abstract), token reverse index',
    '✅ Generated columns — leader_term_key, active_group_id, active_flag enforce one-group/one-assignment/one-term rules',
    '✅ 10 Views — load, workload, eligible advisers, review queue, duplicates, term funnel, term activity, decision times, similarity distribution, admin user overview',
    '✅ 4 Procedures/Functions — fn_utilisation_pct, sp_assign_adviser, sp_find_similar_titles, sp_term_activity',
    '✅ 5 Triggers — proposal status guard, group status guard, capacity guard, high-match audit, role-change audit',
    '✅ Transaction + Rollback — AdviserRepository::assign() and sp_assign_adviser() with EXIT HANDLER',
    '✅ Role-based privileges — app (DML), admin (DDL), report (SELECT on views only)',
    '✅ Seed data — 171 users (incl. 2 admins), 188 groups/proposals, 168 archive titles',
    '✅ Backup/Restore — mysqldump + gzip, scheduled daily, tested restore',
    '✅ 10 Reporting queries — load, workload, queue age, duplicates, funnel, activity, median, similarity, accounts, mismatch',
]
add_bullet_slide(slide, 0.8, 1.4, 11.5, 5.4, db_items, 15, INK, Pt(4))

# =============================================
# SLIDE 6: Similarity Algorithms
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'Three Similarity Algorithms', 36, True, NAVY)

algo_data = [
    ('Jaccard (Default)', 'Word overlap — intersection ÷ union of distinct terms', 'Strengths', 'Fast, explainable, ignores "system" repetition', 'Weakness', 'Misses spelling variants (profiling vs profile)'),
    ('Trigram', 'Character 3-gram overlap — catches misspellings', 'Strengths', 'Detects "profiling" ≈ "profile", respelled names', 'Weakness', 'Higher false positives on short titles'),
    ('Keyword Overlap', 'Term-frequency weighted — repetition counts more', 'Strengths', 'Two titles repeating "system" score higher than one mention', 'Weakness', 'Slightly more expensive to compute'),
]

y = 1.4
for name, desc, s_label, s_val, w_label, w_val in algo_data:
    add_text_box(slide, 0.8, y, 11.5, 0.4, name, 22, True, NAVY)
    add_text_box(slide, 0.8, y + 0.45, 11.5, 0.4, desc, 16, False, INK)
    add_text_box(slide, 0.8, y + 0.9, 1.5, 0.3, s_label + ':', 16, True, AZURE)
    add_text_box(slide, 2.5, y + 0.9, 9, 0.3, s_val, 16, False, INK)
    add_text_box(slide, 0.8, y + 1.25, 1.5, 0.3, w_label + ':', 16, True, RGBColor(0xA3, 0x34, 0x2B))
    add_text_box(slide, 2.5, y + 1.25, 9, 0.3, w_val, 16, False, INK)
    y += 1.7

# =============================================
# SLIDE 7: Proposal Lifecycle
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.7, 'Proposal Lifecycle', 36, True, NAVY)
add_text_box(slide, 0.8, 1.15, 11.5, 0.4, 'Enforced by the application state machine and a database trigger', 16, False, INK_MUTED)

lifecycle_diagram = [
    'draft  -->  submitted  -->  under_review  -->  approved',
    '                                  |',
    '                                  +-->  rejected',
    '                                  +-->  revision  -->  submitted (v+1)',
]
add_mono_block(slide, 0.9, 1.75, 11.5, 1.5, lifecycle_diagram, 15, NAVY)

add_text_box(slide, 0.9, 3.25, 11.5, 0.3, 'A revision re-runs the duplicate check before the new version is accepted.', 13, False, INK_MUTED)

add_text_box(slide, 0.8, 3.75, 11.5, 0.4, 'Transition rules', 18, True, NAVY)
lifecycle_items = [
    'Only Student or Chair may submit; duplicate check blocks a score of 0.70 or higher',
    'Only Adviser or Chair may start review',
    'Only Chair may decide (approve, reject, revision); notes required except for approve',
    'Submitted proposal text is locked as evidence; a revision reopens editing',
    'Every transition writes an audit row: actor, old value, new value, timestamp',
]
add_bullet_slide(slide, 0.8, 4.2, 11.5, 2.5, lifecycle_items, 17, INK, Pt(7))

# =============================================
# SLIDE 8: Adviser Load Balancing
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'Adviser Load Balancing', 36, True, NAVY)

load_items = [
    'Faculty declare max_advisees (default 5) and tagged specializations',
    'Chair assigns groups from live load board (v_adviser_load view)',
    'Two enforcement layers:',
    '  ① Application guard (AdviserRepository::assign) → throws AdviserAtCapacityException',
    '  ② DB trigger (trg_assignments_capacity_guard) → rolls back if active ≥ max',
    'Override (Chair only) bypasses the cap and is recorded as an exception',
    'Completed groups (status = completed) do NOT count toward capacity',
    'Utilisation % displayed on dashboard; 100% = red, 80% = amber, <80% = green',
    'Reassignment closes the prior active row in the same transaction',
]
add_bullet_slide(slide, 0.8, 1.4, 11.5, 4.5, load_items, 20, INK, Pt(10))

# =============================================
# SLIDE 9: Admin Console
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'Admin Console — Operational, Not Academic', 34, True, NAVY)

admin_items = [
    'Accounts: create, edit, deactivate/reactivate, reset password, change role',
    'Guard rails: no self-deactivation or self-demotion; last active admin protected',
    'Terms: exactly one active term; submission windows open and close on schedule',
    'Reference data: departments, programs, specializations',
    'Faculty: capacity (1–20), academic rank, specialization tags',
    'Audit log: filter by actor/action/entity/date, inspect old/new JSON, export CSV',
    'System health: failed jobs, backups, row counts, database size, migration status',
    'Deliberate boundary: admins cannot approve/reject proposals or assign advisers',
]
add_bullet_slide(slide, 0.8, 1.4, 11.5, 4.8, admin_items, 19, INK, Pt(9))

# =============================================
# SLIDE 10: Collaboration & Attachments
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'Review Collaboration & Evidence', 36, True, NAVY)

collab_items = [
    'Threaded comments on every proposal, with replies via parent_id',
    'Private notes visible only to Chair and assigned Adviser',
    'Four in-app notifications: status changed, comment posted, adviser assigned, revision requested',
    'Notification bell with unread count; mark one or all as read',
    'Versioned attachments: UNIQUE(proposal_id, version), 10 MB cap',
    'Server-side MIME sniffing + SHA-256 checksum verified before download',
    'Files live on a private disk and stream through a policy-checked controller',
    'Submission windows are enforced server-side, not just hidden in the UI',
]
add_bullet_slide(slide, 0.8, 1.4, 11.5, 4.8, collab_items, 19, INK, Pt(9))

# =============================================
# SLIDE 11: Analytics
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'Department Analytics', 36, True, NAVY)

analytics_items = [
    'Approval funnel by term and program — pending, approved, rejected, revision',
    'Median time to decision using ROW_NUMBER/COUNT window functions',
    'MySQL 8 has no PERCENTILE_CONT, so the median is computed portably',
    'Similarity distribution across clear, warn and block bands',
    'Adviser workload with capacity, current load and utilisation',
    'Term selector; read-only for the Chair',
    'Backed by five analytics views, one procedure and one trigger',
    'Same view definitions serve the reports and the dashboard',
]
add_bullet_slide(slide, 0.8, 1.4, 11.5, 4.8, analytics_items, 19, INK, Pt(9))

# =============================================
# SLIDE 12: Security & API
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'Security & API', 36, True, NAVY)

sec_items = [
    'Sanctum token auth — POST /api/auth/token → Bearer token',
    'Role middleware (role:student|adviser|chair) + Policies (ownership + role)',
    'Rate limits: login 5/min (email+IP), similarity 30/min, API 60/min',
    'CSP, HSTS, X-Frame-Options: DENY, Referrer-Policy, Permissions-Policy',
    'Session cookies: HttpOnly, Secure, SameSite=Lax, encrypted',
    'Three DB users: app (DML), admin (DDL), report (SELECT on views)',
    'REST API mirrors web UI — 8 endpoints, correct codes (201, 409, 422)',
]
add_bullet_slide(slide, 0.8, 1.4, 11.5, 4.5, sec_items, 20, INK, Pt(10))

# =============================================
# SLIDE 13: Testing & Quality
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'Testing & Quality', 36, True, NAVY)

test_items = [
    '48 tests / 137 assertions — all passing (MySQL thesishub_test schema)',
    'Unit: TextNormalizer (9), Similarity Strategies (7)',
    'Feature: State Machine (8), Auth (8), Authorization (9), Analytics (3), Capacity (3)',
    'Tests run against a real MySQL schema — triggers, views, procedures exercised',
    'Pint code style clean across the application',
    'WCAG 2.2 AA — contrast, focus, ARIA live, skip links, reduced motion',
    'Query monitor (local) logs slow queries >500ms',
    'Backup/restore tested end-to-end',
]
add_bullet_slide(slide, 0.8, 1.4, 11.5, 4.8, test_items, 18, INK, Pt(8))

# =============================================
# SLIDE 14: Deliverables
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, WHITE)
add_accent_bar(slide)
add_text_box(slide, 0.8, 0.5, 11.5, 0.8, 'Deliverables (in /docs)', 36, True, NAVY)

deliverables = [
    '📄 WST2_Documentation.docx → .pdf — Functional spec, admin console, collaboration, attachments, analytics, API, security, deployment',
    '📄 ADS_Documentation.docx → .pdf — 3NF schema, 10 views, 4 routines, 5 triggers, transactions, privileges, seed data, backup, 10 reporting queries',
    '📊 Final_Presentation.pptx — This deck (15 slides)',
    '',
    'All .docx files convert to PDF via LibreOffice headless for submission',
    'IBM Plex Sans/Mono used throughout to match the product',
]
add_bullet_slide(slide, 0.8, 1.4, 11.5, 4.5, deliverables, 22, INK, Pt(14))

# =============================================
# SLIDE 15: Thank You / Questions
# =============================================
slide = prs.slides.add_slide(prs.slide_layouts[6])
add_bg(slide, NAVY)
add_accent_bar(slide, 0, 0.15)

add_text_box(slide, 1, 2.0, 11, 1.5, 'Thank You', 54, True, WHITE, PP_ALIGN.CENTER)
add_text_box(slide, 1, 3.5, 11, 1.0, 'Questions?', 36, False, RGBColor(0x7C, 0xC0, 0xF2), PP_ALIGN.CENTER)
add_text_box(slide, 1, 4.8, 11, 0.8, 'ThesisHub — Every title checked before it reaches the panel.', 20, False, RGBColor(0xB9, 0xC9, 0xDB), PP_ALIGN.CENTER)
add_text_box(slide, 1, 5.8, 11, 0.5, 'College of Computer Studies · Capstone 2026', 16, False, INK_LIGHT, PP_ALIGN.CENTER)

# Footer on every content slide: a hairline rule, the product name, and the
# page number. The title and closing slides stay clean.
def add_footer(slide, number):
    rule = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0.8), Inches(7.02), Inches(11.73), Pt(0.75))
    rule.fill.solid()
    rule.fill.fore_color.rgb = RGBColor(0xD7, 0xDF, 0xE8)
    rule.line.fill.background()
    add_text_box(slide, 0.8, 7.1, 8.0, 0.3, 'ThesisHub · ITPE 130 · WST2 / ADS', 9, False, INK_LIGHT)
    add_text_box(slide, 10.5, 7.1, 2.0, 0.3, str(number), 9, False, INK_LIGHT, PP_ALIGN.RIGHT)


for index, slide in enumerate(prs.slides, start=1):
    if index == 1 or index == len(prs.slides):
        continue
    add_footer(slide, index)

# Save PPTX
pptx_path = os.path.join(OUTPUT_DIR, 'Final_Presentation.pptx')
prs.save(pptx_path)
rebrand_ooxml_fonts(pptx_path)
print(f"Saved: {pptx_path}")

print("\nAll documentation generated successfully!")
print(f"  - {wst2_path}")
print(f"  - {ads_path}")
print(f"  - {pptx_path}")