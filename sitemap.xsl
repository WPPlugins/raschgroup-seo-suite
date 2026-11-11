<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet
    version="1.0"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
    xmlns:sitemap="http://www.sitemaps.org/schemas/sitemap/0.9"
    xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
    xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"
    xmlns:xhtml="http://www.w3.org/1999/xhtml"
    exclude-result-prefixes="sitemap image video xhtml">

    <xsl:output method="html" encoding="UTF-8" indent="yes"/>

    <xsl:template match="/">
        <html lang="en">
            <head>
                <meta charset="UTF-8"/>
                <meta name="viewport" content="width=device-width, initial-scale=1"/>
                <title>
                    <xsl:choose>
                        <xsl:when test="sitemap:sitemapindex">Raschgroup SEO · Sitemap Index</xsl:when>
                        <xsl:otherwise>Raschgroup SEO · URLs</xsl:otherwise>
                    </xsl:choose>
                </title>
                <style type="text/css"><![CDATA[
                    :root { color-scheme: dark; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #cbd5e1; background: #071d2c; }
                    * { box-sizing: border-box; }
                    body { margin: 0; min-height: 100vh; background: #071d2c; color: #cbd5e1; }
                    .shell { width: min(1180px, calc(100% - 40px)); margin: 40px auto; overflow: hidden; border: 1px solid #25465d; border-radius: 18px; background: #0b2638; box-shadow: 0 24px 70px rgba(0, 0, 0, .28); }
                    .hero { padding: 30px 32px; border-bottom: 1px solid #2d526b; background: linear-gradient(120deg, #0d3552, #155fa1); }
                    .eyebrow { display: block; margin-bottom: 8px; color: #84d8ff; font-size: 12px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
                    h1 { margin: 0; color: #fff; font-family: Georgia, "Times New Roman", serif; font-size: clamp(28px, 4vw, 42px); font-weight: 500; line-height: 1.15; }
                    .summary { margin: 0; padding: 20px 32px; border-bottom: 1px solid #24445a; color: #c7d8e5; font-size: 16px; }
                    .summary strong { color: #6ec6ff; }
                    .table-wrap { overflow-x: auto; padding: 0 32px 28px; }
                    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
                    th { padding: 14px 12px; color: #6f93aa; font-size: 10px; font-weight: 800; letter-spacing: .08em; text-align: left; text-transform: uppercase; }
                    th.number, td.number { width: 54px; text-align: center; }
                    th.compact, td.compact { width: 120px; text-align: right; }
                    th.modified, td.modified { width: 220px; text-align: right; }
                    td { padding: 18px 12px; border-top: 1px solid #24445a; color: #a8bfd0; font-size: 13px; vertical-align: top; }
                    tbody tr:hover { background: #102f43; }
                    td.number { color: #63b3ed; font-weight: 800; }
                    a { color: #64b5f6; font-size: 14px; font-weight: 700; overflow-wrap: anywhere; text-decoration: none; }
                    a:hover, a:focus { color: #b8e2ff; text-decoration: underline; }
                    .details { display: grid; gap: 8px; margin-top: 12px; }
                    .detail { padding: 9px 12px; border-left: 3px solid #f47a23; border-radius: 0 8px 8px 0; background: #0a2131; color: #9fb9cb; font-size: 12px; }
                    .detail strong { color: #f6a15f; }
                    .detail a { font-size: 12px; }
                    footer { padding: 20px 32px; border-top: 1px solid #24445a; color: #6f93aa; font-size: 12px; text-align: center; }
                    @media (max-width: 760px) {
                        .shell { width: calc(100% - 20px); margin: 10px auto; border-radius: 12px; }
                        .hero { padding: 24px 18px; }
                        .summary { padding: 16px 18px; }
                        .table-wrap { padding: 0 10px 18px; }
                        table, tbody, tr, td { display: block; width: 100%; }
                        thead { display: none; }
                        tr { padding: 14px 8px; border-top: 1px solid #24445a; }
                        td { padding: 5px 0; border: 0; text-align: left !important; }
                        td.number { display: none; }
                        td.compact::before, td.modified::before { display: inline-block; min-width: 118px; color: #6f93aa; font-size: 10px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
                        td.frequency::before { content: "Frequency"; }
                        td.priority::before { content: "Priority"; }
                        td.modified::before { content: "Last modified"; }
                    }
                ]]></style>
            </head>
            <body>
                <main class="shell">
                    <header class="hero">
                        <span class="eyebrow">Raschgroup · PWRSTACK / RSO</span>
                        <h1>
                            <xsl:choose>
                                <xsl:when test="sitemap:sitemapindex">SEO Sitemap Index</xsl:when>
                                <xsl:otherwise>SEO Sitemap URLs</xsl:otherwise>
                            </xsl:choose>
                        </h1>
                    </header>
                    <xsl:choose>
                        <xsl:when test="sitemap:sitemapindex">
                            <p class="summary">This index contains <strong><xsl:value-of select="count(sitemap:sitemapindex/sitemap:sitemap)"/></strong> sitemaps.</p>
                        </xsl:when>
                        <xsl:otherwise>
                            <p class="summary">This sitemap contains <strong><xsl:value-of select="count(sitemap:urlset/sitemap:url)"/></strong> URLs.</p>
                        </xsl:otherwise>
                    </xsl:choose>
                    <div class="table-wrap"><xsl:apply-templates select="sitemap:sitemapindex|sitemap:urlset"/></div>
                    <footer>Raschgroup · Digitale Lösungen mit Substanz</footer>
                </main>
            </body>
        </html>
    </xsl:template>

    <xsl:template match="sitemap:sitemapindex">
        <table>
            <thead><tr><th class="number">#</th><th>URL</th><th class="modified">Last modified</th></tr></thead>
            <tbody>
                <xsl:for-each select="sitemap:sitemap">
                    <tr>
                        <td class="number"><xsl:value-of select="position()"/></td>
                        <td><a href="{sitemap:loc}"><xsl:value-of select="sitemap:loc"/></a></td>
                        <td class="modified"><xsl:value-of select="sitemap:lastmod"/></td>
                    </tr>
                </xsl:for-each>
            </tbody>
        </table>
    </xsl:template>

    <xsl:template match="sitemap:urlset">
        <table>
            <thead>
                <tr>
                    <th class="number">#</th><th>URL</th>
                    <xsl:if test="sitemap:url/sitemap:changefreq"><th class="compact">Frequency</th></xsl:if>
                    <xsl:if test="sitemap:url/sitemap:priority"><th class="compact">Priority</th></xsl:if>
                    <xsl:if test="sitemap:url/sitemap:lastmod"><th class="modified">Last modified</th></xsl:if>
                </tr>
            </thead>
            <tbody>
                <xsl:for-each select="sitemap:url">
                    <tr>
                        <td class="number"><xsl:value-of select="position()"/></td>
                        <td>
                            <a href="{sitemap:loc}"><xsl:value-of select="sitemap:loc"/></a>
                            <xsl:if test="xhtml:link|image:image|video:video">
                                <div class="details"><xsl:apply-templates select="xhtml:link|image:image|video:video"/></div>
                            </xsl:if>
                        </td>
                        <xsl:if test="../sitemap:url/sitemap:changefreq"><td class="compact frequency"><xsl:value-of select="sitemap:changefreq"/></td></xsl:if>
                        <xsl:if test="../sitemap:url/sitemap:priority"><td class="compact priority"><xsl:value-of select="sitemap:priority"/></td></xsl:if>
                        <xsl:if test="../sitemap:url/sitemap:lastmod"><td class="modified"><xsl:value-of select="sitemap:lastmod"/></td></xsl:if>
                    </tr>
                </xsl:for-each>
            </tbody>
        </table>
    </xsl:template>

    <xsl:template match="xhtml:link">
        <div class="detail"><strong>Alternate: </strong><a href="{@href}"><xsl:value-of select="@href"/></a><xsl:if test="@hreflang"> · <xsl:value-of select="@hreflang"/></xsl:if></div>
    </xsl:template>

    <xsl:template match="image:image">
        <div class="detail"><strong>Image: </strong><a href="{image:loc}"><xsl:value-of select="image:loc"/></a></div>
    </xsl:template>

    <xsl:template match="video:video">
        <div class="detail">
            <strong>Video: </strong>
            <xsl:choose>
                <xsl:when test="video:player_loc"><a href="{video:player_loc}"><xsl:value-of select="video:player_loc"/></a></xsl:when>
                <xsl:otherwise><a href="{video:content_loc}"><xsl:value-of select="video:content_loc"/></a></xsl:otherwise>
            </xsl:choose>
        </div>
    </xsl:template>
</xsl:stylesheet>
