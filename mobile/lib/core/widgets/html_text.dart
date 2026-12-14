import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

/// Renders a small subset of HTML (p, br, h1-h4, ul/ol/li, a, strong/b,
/// em/i, blockquote, div/section, table) as Flutter widgets.
///
/// No external HTML package — a tiny hand-rolled parser produces block
/// widgets and inline [TextSpan]s. Links are styled but not launched.
class HtmlText extends StatelessWidget {
  const HtmlText(this.html, {super.key, this.style, this.textStyle});

  final String html;
  final TextStyle? style;
  final TextStyle? textStyle;

  @override
  Widget build(BuildContext context) {
    final nodes = _HtmlParser(html).parse();
    final base =
        textStyle ??
        style ??
        const TextStyle(
          fontSize: 14,
          height: 1.6,
          color: AppColors.textPrimary,
        );
    final blocks = _renderBlocks(nodes, base);
    if (blocks.isEmpty) {
      return Text(_plainText(nodes), style: base);
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: blocks,
    );
  }

  // ── Block rendering ─────────────────────────────────────────────

  List<Widget> _renderBlocks(List<_Node> nodes, TextStyle base) {
    final widgets = <Widget>[];
    var i = 0;
    while (i < nodes.length) {
      final n = nodes[i];
      if (_isBlock(n)) {
        widgets.addAll(_renderBlock(n, base));
        i++;
      } else {
        // gather run of inline nodes
        final run = <_Node>[];
        while (i < nodes.length && !_isBlock(nodes[i])) {
          run.add(nodes[i]);
          i++;
        }
        final text = _plainText(run).trim();
        if (text.isNotEmpty) {
          widgets.add(
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Text.rich(TextSpan(children: _inlineSpans(run, base))),
            ),
          );
        }
      }
    }
    return widgets;
  }

  List<Widget> _renderBlock(_Node n, TextStyle base) {
    final tag = n.tag;
    switch (tag) {
      case 'p':
        return [
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: n.children.isEmpty
                ? const SizedBox.shrink()
                : _richOrBlocks(n.children, base),
          ),
        ];
      case 'h1':
      case 'h2':
      case 'h3':
      case 'h4':
      case 'h5':
      case 'h6':
        final size = switch (tag) {
          'h1' => 22.0,
          'h2' => 20.0,
          'h3' => 18.0,
          'h4' => 16.0,
          'h5' => 15.0,
          _ => 14.0,
        };
        return [
          Padding(
            padding: const EdgeInsets.only(top: 8, bottom: 8),
            child: Text.rich(
              TextSpan(
                children: _inlineSpans(
                  n.children,
                  base.copyWith(
                    fontSize: size,
                    fontWeight: FontWeight.w800,
                    height: 1.3,
                  ),
                ),
              ),
            ),
          ),
        ];
      case 'ul':
      case 'ol':
        return [_renderList(n, base, ordered: tag == 'ol')];
      case 'blockquote':
        return [
          Container(
            margin: const EdgeInsets.symmetric(vertical: 8),
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.06),
              border: const Border(
                left: BorderSide(color: AppColors.primary, width: 3),
              ),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Text.rich(
              TextSpan(
                style: base.copyWith(fontStyle: FontStyle.italic),
                children: _inlineSpans(
                  n.children,
                  base.copyWith(fontStyle: FontStyle.italic),
                ),
              ),
            ),
          ),
        ];
      case 'br':
        return [const SizedBox(height: 8)];
      case 'table':
        return _renderTable(n, base);
      case 'hr':
        return [
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 10),
            child: Divider(),
          ),
        ];
      case 'img':
        // Images are skipped (no network fetch inside HtmlText).
        return const [];
      default:
        // div/section/article/span-with-blocks etc. — recurse.
        return _renderBlocks(n.children, base);
    }
  }

  /// Renders children: inline run → paragraph, blocks → recurse.
  Widget _richOrBlocks(List<_Node> children, TextStyle base) {
    final blocks = _renderBlocks(children, base);
    if (blocks.length == 1) return blocks.first;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: blocks,
    );
  }

  Widget _renderList(_Node n, TextStyle base, {required bool ordered}) {
    final items = n.children.where((c) => c.tag == 'li').toList();
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          for (var i = 0; i < items.length; i++)
            Padding(
              padding: const EdgeInsets.only(bottom: 4),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SizedBox(
                    width: 24,
                    child: Text(
                      ordered ? '${i + 1}.' : '•',
                      style: base.copyWith(fontWeight: FontWeight.w700),
                    ),
                  ),
                  Expanded(
                    child: Text.rich(
                      TextSpan(children: _inlineSpans(items[i].children, base)),
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }

  List<Widget> _renderTable(_Node n, TextStyle base) {
    final rows = <Widget>[];
    void walk(_Node node) {
      for (final c in node.children) {
        if (c.tag == 'tr') {
          final cells = c.children
              .where((x) => x.tag == 'td' || x.tag == 'th')
              .map((x) => _plainText(x.children).trim())
              .where((s) => s.isNotEmpty)
              .join('  ·  ');
          if (cells.isNotEmpty) {
            rows.add(
              Padding(
                padding: const EdgeInsets.only(bottom: 4),
                child: Text(cells, style: base),
              ),
            );
          }
        } else if (c.tag == 'tbody' ||
            c.tag == 'thead' ||
            c.tag == 'tfoot' ||
            c.tag == 'table') {
          walk(c);
        }
      }
    }

    walk(n);
    return rows;
  }

  // ── Inline rendering ────────────────────────────────────────────

  static List<TextSpan> _inlineSpans(
    List<_Node> nodes,
    TextStyle base, {
    bool bold = false,
    bool italic = false,
  }) {
    final spans = <TextSpan>[];
    for (final n in nodes) {
      if (n.isText) {
        spans.add(TextSpan(text: n.text, style: base));
        continue;
      }
      switch (n.tag) {
        case 'br':
          spans.add(TextSpan(text: '\n', style: base));
          break;
        case 'strong':
        case 'b':
          spans.addAll(
            _inlineSpans(n.children, base, bold: true, italic: italic),
          );
          break;
        case 'em':
        case 'i':
          spans.addAll(
            _inlineSpans(n.children, base, bold: bold, italic: true),
          );
          break;
        case 'u':
          spans.addAll(
            _inlineSpans(
              n.children,
              base.copyWith(decoration: TextDecoration.underline),
              bold: bold,
              italic: italic,
            ),
          );
          break;
        case 'a':
          spans.addAll(
            _inlineSpans(
              n.children,
              base.copyWith(
                color: AppColors.secondary,
                decoration: TextDecoration.underline,
                decorationColor: AppColors.secondary,
              ),
              bold: bold,
              italic: italic,
            ),
          );
          break;
        case 'code':
          spans.addAll(
            _inlineSpans(
              n.children,
              base.copyWith(
                fontFamily: 'monospace',
                backgroundColor: AppColors.border,
              ),
              bold: bold,
              italic: italic,
            ),
          );
          break;
        default:
          spans.addAll(
            _inlineSpans(n.children, base, bold: bold, italic: italic),
          );
      }
    }
    if (bold || italic) {
      for (var i = 0; i < spans.length; i++) {
        final s = spans[i];
        spans[i] = TextSpan(
          text: s.text,
          children: s.children,
          style: (s.style ?? base).copyWith(
            fontWeight: bold ? FontWeight.w700 : null,
            fontStyle: italic ? FontStyle.italic : null,
          ),
          recognizer: s.recognizer,
        );
      }
    }
    return spans;
  }

  static bool _isBlock(_Node n) {
    if (n.isText) return false;
    const blocks = {
      'p',
      'h1',
      'h2',
      'h3',
      'h4',
      'h5',
      'h6',
      'ul',
      'ol',
      'li',
      'blockquote',
      'pre',
      'table',
      'div',
      'section',
      'article',
      'header',
      'footer',
      'aside',
      'hr',
      'img',
      'figure',
      'figcaption',
      'br',
    };
    return blocks.contains(n.tag);
  }

  static String _plainText(List<_Node> nodes) {
    final buf = StringBuffer();
    for (final n in nodes) {
      if (n.isText) {
        buf.write(n.text);
      } else {
        switch (n.tag) {
          case 'br':
            buf.write('\n');
            break;
          case 'li':
            buf.write('• ${_plainText(n.children)}\n');
            break;
          default:
            buf.write(_plainText(n.children));
            if (n.tag == 'p' ||
                n.tag == 'div' ||
                n.tag == 'h1' ||
                n.tag == 'h2' ||
                n.tag == 'h3' ||
                n.tag == 'h4' ||
                n.tag == 'tr') {
              buf.write('\n');
            }
        }
      }
    }
    return buf.toString();
  }
}

// ── Tiny HTML parser ───────────────────────────────────────────────

class _Node {
  _Node.text(this.text) : tag = null, children = const [];
  _Node.tag(this.tag, this.children) : text = null;

  final String? tag;
  final String? text;
  final List<_Node> children;

  bool get isText => tag == null;
}

class _HtmlParser {
  _HtmlParser(this.html);

  final String html;
  int _i = 0;

  List<_Node> parse() {
    final nodes = _parseUntil(null);
    return nodes;
  }

  /// Parses nodes until [closingTag] (or end of input).
  List<_Node> _parseUntil(String? closingTag) {
    final out = <_Node>[];
    final len = html.length;
    final textBuf = StringBuffer();

    void flushText() {
      if (textBuf.isEmpty) return;
      final t = _decodeEntities(textBuf.toString());
      textBuf.clear();
      if (t.trim().isNotEmpty || t.contains(' ')) {
        out.add(_Node.text(t));
      }
    }

    while (_i < len) {
      final lt = html.indexOf('<', _i);
      if (lt == -1) {
        textBuf.write(html.substring(_i));
        _i = len;
        break;
      }
      if (lt > _i) {
        textBuf.write(html.substring(_i, lt));
      }
      _i = lt;

      // Comment / doctype / processing instruction → skip.
      if (html.startsWith('<!--', _i)) {
        final end = html.indexOf('-->', _i + 4);
        _i = end == -1 ? len : end + 3;
        continue;
      }
      if (html.startsWith('<!', _i) || html.startsWith('<?', _i)) {
        final end = html.indexOf('>', _i + 2);
        _i = end == -1 ? len : end + 1;
        continue;
      }

      final gt = html.indexOf('>', _i + 1);
      if (gt == -1) {
        textBuf.write(html.substring(_i));
        _i = len;
        break;
      }
      final raw = html.substring(_i + 1, gt); // inside <...>
      _i = gt + 1;

      final isClose = raw.trimLeft().startsWith('/');
      final selfClose = raw.trimRight().endsWith('/');
      final nameMatch = RegExp(r'^\s*/?\s*([a-zA-Z0-9]+)')
          .firstMatch(raw.trim());
      if (nameMatch == null) continue;
      final name = nameMatch.group(1)!.toLowerCase();

      if (isClose) {
        flushText();
        if (closingTag == null || name == closingTag) {
          return out;
        }
        // Mismatched close tag — ignore it.
        continue;
      }

      // Self-closing or void element.
      final voidTags = {'br', 'hr', 'img', 'input', 'meta', 'link'};
      if (selfClose || voidTags.contains(name)) {
        flushText();
        if (name == 'br' || name == 'hr' || name == 'img') {
          out.add(_Node.tag(name, const []));
        }
        continue;
      }

      flushText();
      final children = _parseUntil(name);
      out.add(_Node.tag(name, children));
    }

    flushText();
    return out;
  }

  static String _decodeEntities(String s) {
    return s
        .replaceAll('&nbsp;', ' ')
        .replaceAll('&amp;', '&')
        .replaceAll('&lt;', '<')
        .replaceAll('&gt;', '>')
        .replaceAll('&quot;', '"')
        .replaceAll('&#39;', "'")
        .replaceAll('&#x27;', "'")
        .replaceAllMapped(RegExp(r'&#(\d+);'), (m) {
          final code = int.tryParse(m.group(1)!) ?? 0;
          return code > 0 ? String.fromCharCode(code) : m.group(0)!;
        });
  }
}
