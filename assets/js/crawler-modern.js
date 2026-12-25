(function () {
  "use strict";

  var config = window.rsosesu_object || {};
  var crawlerRoot = document.getElementById("rsosesu-crawler-modern");
  var premiumRoot = document.getElementById("rsosesu-premium-analysis-modern");
  var root = crawlerRoot || premiumRoot;
  if (!root || !config.rest_api || !config.token) return;
  // A second evaluation would start another premium-post request. Its later
  // response can replace an already interactive picker and collapse an open
  // native select menu. Keep one controller per rendered root.
  if (root.dataset.rsosesuModernInitialized === "1") return;
  root.dataset.rsosesuModernInitialized = "1";

  var state = { rows: [], query: "", type: "all", health: "all", sort: "score-asc", selected: [], visibleIds: [] };

  function t(value) {
    return window.rsosesuI18n && typeof window.rsosesuI18n.t === "function"
      ? window.rsosesuI18n.t(String(value == null ? "" : value))
      : String(value == null ? "" : value);
  }

  function escapeHtml(value) {
    return String(value == null ? "" : value).replace(/[&<>'"]/g, function (char) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", "'": "&#039;", '"': "&quot;" }[char];
    });
  }

  function stripHtml(value) {
    var parsed = new DOMParser().parseFromString(String(value == null ? "" : value), "text/html");
    return (parsed.body.textContent || "").trim();
  }

  function valueOf(value, fallback) {
    if (value && typeof value === "object" && !Array.isArray(value) && Object.prototype.hasOwnProperty.call(value, "value")) {
      return value.value;
    }
    return value == null ? fallback : value;
  }

  function listOf(value) {
    var unwrapped = valueOf(value, []);
    if (Array.isArray(unwrapped)) return unwrapped;
    return unwrapped == null || unwrapped === "" ? [] : [unwrapped];
  }

  function request(path, options) {
    var settings = options || {};
    var url = config.rest_api.replace(/\/?$/, "/") + path;
    settings.headers = Object.assign({ "Content-Type": "application/json", "X-WP-Nonce": config.token }, settings.headers || {});
    return fetch(url, settings).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (body) {
        if (!response.ok || (body && body.code && body.message)) {
          var error = new Error(body.message || "The analysis could not be loaded.");
          error.code = body.code || "";
          error.status = response.status;
          throw error;
        }
        return body;
      });
    });
  }

  function statusMeta(status) {
    var map = {
      good: { label: "Passed", icon: "✓" },
      warning: { label: "Improve", icon: "!" },
      critical: { label: "Critical", icon: "×" },
      info: { label: "Notice", icon: "i" }
    };
    return map[status] || map.info;
  }

  function apiCriteria(data) {
    var categoryLabels = {
      snippet: "Snippet", relevance: "Relevance", content: "Content", structure: "Structure",
      media: "Media", links: "Links", technical: "Technical", performance: "Performance"
    };
    return listOf(data.premium_criteria || data.criteria).map(function (item) {
      item = item || {};
      return {
        code: String(item.code || "criterion"),
        category: categoryLabels[item.category] || stripHtml(item.category || "Analysis"),
        title: stripHtml(item.title || item.code || "Criterion"),
        status: ["critical", "warning", "good", "info"].indexOf(item.status) !== -1 ? item.status : "info",
        value: stripHtml(item.value || "–"),
        hint: stripHtml(item.recommendation || item.hint || "")
      };
    });
  }

  function scoreFor(data) {
    var rawScore = data.premium_score != null ? data.premium_score : data.score;
    var supplied = rawScore === null || rawScore === "" || typeof rawScore === "undefined" ? NaN : Number(rawScore);
    if (Number.isFinite(supplied)) return Math.max(0, Math.min(100, Math.round(supplied)));
    return 0;
  }

  function normalizeIssues(data) {
    var issues = listOf(data.premium_issues || data.issues);
    return issues.map(function (issue, index) {
      if (typeof issue === "string") return { title: issue, message: "", severity: "warning", key: index };
      issue = issue || {};
      var severity = String(issue.severity || issue.level || issue.status || "warning").toLowerCase();
      if (/error|critical|high|danger/.test(severity)) severity = "critical";
      else if (/pass|good|success/.test(severity)) severity = "good";
      else severity = "warning";
      return {
        title: stripHtml(issue.title || issue.label || issue.rule || issue.code || "SEO-Notice"),
        message: stripHtml(issue.message || issue.description || issue.recommendation || issue.hint || ""),
        severity: severity,
        key: issue.code || index
      };
    });
  }

  function safeUrl(value) {
    var url = String(value == null ? "" : value).trim();
    return /^(https?:\/\/|mailto:|tel:|\/|#|\.\.?\/)/i.test(url) ? url : "";
  }

  function technicalStatus(item) {
    var curlData = item && typeof item.curlData === "object" ? item.curlData : {};
    var statusText = String(curlData.status == null ? "" : curlData.status).toLowerCase();
    var fallbackStatus = /^\d{3}$/.test(statusText) ? statusText : 0;
    var httpStatus = Number(curlData.http_status || fallbackStatus || 0);
    var hasError = Boolean(curlData.curl_error) || httpStatus >= 400 || curlData.status === false || /error|fail|timeout|unreachable/.test(statusText);
    var wasChecked = Boolean(httpStatus || curlData.curl_error || curlData.status);
    if (hasError) return { key: "critical", label: httpStatus ? "HTTP " + httpStatus : "Error" };
    if (wasChecked) return { key: "good", label: httpStatus ? "HTTP " + httpStatus : "Reachable" };
    return { key: "info", label: "Not checked" };
  }

  function techEmpty(label) {
    return '<div class="rsosesu-tech-empty"><span class="dashicons dashicons-minus"></span><p>No ' + escapeHtml(label) + ' found.</p></div>';
  }

  function techTable(headers, rows) {
    if (!rows.length) return "";
    return '<div class="rsosesu-tech-table-wrap"><table class="rsosesu-tech-table"><thead><tr>' + headers.map(function (header) {
      return '<th>' + escapeHtml(header) + '</th>';
    }).join("") + '</tr></thead><tbody>' + rows.map(function (row) {
      return '<tr' + (row.status ? ' data-status="' + escapeHtml(row.status) + '"' : "") + '>' + row.cells.map(function (cell, index) {
        return '<td data-label="' + escapeHtml(headers[index]) + '">' + cell + '</td>';
      }).join("") + '</tr>';
    }).join("") + '</tbody></table></div>';
  }

  function technicalDetails(data) {
    var images = listOf(data.images);
    var anchors = listOf(data.anchors);
    var metas = listOf(data.metas);
    var links = listOf(data.links);
    var videos = listOf(data.videos);
    var scripts = listOf(data.scripts);
    var keywords = listOf(data.keywords);
    var descriptions = listOf(data.descriptions);
    var headings = [];
    [1, 2, 3, 4, 5, 6].forEach(function (level) {
      listOf(data["h" + level]).forEach(function (heading) {
        headings.push({ level: "H" + level, text: stripHtml(heading) });
      });
    });
    var brokenAnchors = anchors.filter(function (anchor) { return technicalStatus(anchor).key === "critical"; });
    var words = Number(valueOf(data.content_words_count, 0)) || 0;
    var contentLength = Number(valueOf(data.content_length, 0)) || 0;
    var totalTime = Number(valueOf(data.CURLINFO_TOTAL_TIME, 0));
    var firstByte = Number(valueOf(data.CURLINFO_STARTTRANSFER_TIME, 0));
    var redirects = Number(valueOf(data.CURLINFO_REDIRECT_COUNT, 0)) || 0;

    var imageRows = images.map(function (image) {
      image = image || {};
      var src = safeUrl(image.src);
      var size = image.image_size && typeof image.image_size === "object" ? image.image_size : [];
      var dimensions = size[0] && size[1] ? Number(size[0]) + " × " + Number(size[1]) + " px" : "–";
      return { cells: [
        src ? '<a class="rsosesu-tech-image" href="' + escapeHtml(src) + '" target="_blank" rel="noopener noreferrer"><img src="' + escapeHtml(src) + '" alt="" loading="lazy"><span>' + escapeHtml(src) + '</span></a>' : "–",
        escapeHtml(stripHtml(image.title) || "–"),
        escapeHtml(stripHtml(image.alt) || "Missing"),
        escapeHtml(dimensions + (size.mime ? " · " + size.mime : ""))
      ] };
    });
    var anchorRows = anchors.map(function (anchor) {
      anchor = anchor || {};
      var href = safeUrl(anchor.href);
      var status = technicalStatus(anchor);
      var curlData = anchor.curlData && typeof anchor.curlData === "object" ? anchor.curlData : {};
      return { status: status.key, cells: [
        href ? '<a href="' + escapeHtml(href) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(anchor.href) + '</a>' : escapeHtml(anchor.href || "–"),
        escapeHtml(stripHtml(anchor.text || anchor.content || anchor.frequent) || "–"),
        '<span class="rsosesu-tech-status rsosesu-tech-status--' + status.key + '">' + escapeHtml(status.label) + '</span>',
        escapeHtml(stripHtml(curlData.curl_error) || "–")
      ] };
    });
    var metaRows = metas.map(function (meta) {
      meta = meta || {};
      return { cells: [escapeHtml(meta.name || "–"), escapeHtml(meta.property || "–"), '<span class="rsosesu-tech-long">' + escapeHtml(meta.content || "–") + '</span>'] };
    });
    var linkRows = links.map(function (link) {
      link = link || {};
      var href = safeUrl(link.href);
      return { cells: [href ? '<a href="' + escapeHtml(href) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(link.href) + '</a>' : escapeHtml(link.href || "–"), escapeHtml(link.rel || "–"), escapeHtml(link.hreflang || "–")] };
    });
    var scriptRows = scripts.map(function (script) {
      script = script || {};
      var src = safeUrl(script.src);
      var flags = [script.async ? "async" : "", script.defer ? "defer" : "", script.nomodule ? "nomodule" : ""].filter(Boolean).join(", ") || "–";
      var content = String(script.content == null ? "" : script.content);
      return { cells: [
        src ? '<a href="' + escapeHtml(src) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(script.src) + '</a>' : escapeHtml(script.src || "Inline script"),
        escapeHtml(script.type || "–"),
        escapeHtml(flags),
        content ? '<details class="rsosesu-code-details"><summary>Content anzeigen</summary><pre><code>' + escapeHtml(content) + '</code></pre></details>' : "–"
      ] };
    });
    var videoRows = videos.map(function (video) {
      video = video || {};
      var sources = listOf(video.videoSrc || video.sources).map(function (source) {
        source = source || {};
        var src = safeUrl(source.src);
        return '<div>' + (src ? '<a href="' + escapeHtml(src) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(source.src) + '</a>' : escapeHtml(source.src || "–")) + (source.type ? '<small>' + escapeHtml(source.type) + '</small>' : "") + '</div>';
      }).join("") || "–";
      return { cells: [escapeHtml(video.title || "–"), escapeHtml(video.description || "–"), escapeHtml(video.poster || "–"), sources] };
    });
    var headingRows = headings.map(function (heading) { return { cells: ['<strong>' + heading.level + '</strong>', escapeHtml(heading.text || "–")] }; });
    var snippetRows = keywords.map(function (item) { item = item || {}; return { cells: ["Keyword", escapeHtml(stripHtml(valueOf(item, item.value || item)) || "–"), escapeHtml(stripHtml(item.status) || "–")] }; })
      .concat(descriptions.map(function (item) { item = item || {}; return { cells: ["Description", escapeHtml(stripHtml(valueOf(item, item.value || item)) || "–"), escapeHtml(stripHtml(item.status) || "–")] }; }));

    function panel(category, kicker, title, count, body, emptyLabel, extra) {
      return '<section class="rsosesu-section-card rsosesu-tech-panel" data-tech-panel="' + category + '"><div class="rsosesu-section-heading"><div><span class="rsosesu-section-kicker">' + kicker + '</span><h2>' + title + '</h2></div><span class="rsosesu-count-badge">' + count + '</span></div>' + (extra || "") + (body || techEmpty(emptyLabel)) + '</section>';
    }

    return '<section class="rsosesu-technical-section"><div class="rsosesu-technical-heading"><div><span class="rsosesu-section-kicker">Raw crawler data</span><h2>Technical page data</h2><p>All detected content, HTML elements, and link checks for this page.</p></div></div>' +
      '<div class="rsosesu-tech-overview"><article><span>Words</span><strong>' + words.toLocaleString("en-US") + '</strong><small>' + contentLength.toLocaleString("en-US") + ' characters</small></article><article><span>Media</span><strong>' + (images.length + videos.length) + '</strong><small>' + images.length + ' images · ' + videos.length + ' videos</small></article><article class="' + (brokenAnchors.length ? "is-critical" : "is-good") + '"><span>Link errors</span><strong>' + brokenAnchors.length + '</strong><small>' + anchors.length + ' anchors detected</small></article><article><span>Load time</span><strong>' + (Number.isFinite(totalTime) && totalTime > 0 ? totalTime.toFixed(2) + " s" : "–") + '</strong><small>TTFB ' + (Number.isFinite(firstByte) && firstByte > 0 ? firstByte.toFixed(2) + " s" : "–") + ' · ' + redirects + ' Redirects</small></article></div>' +
      '<nav class="rsosesu-tech-tabs" aria-label="Filter technical details"><button class="is-active" type="button" data-tech-target="all">All</button><button type="button" data-tech-target="content">Content & meta</button><button type="button" data-tech-target="media">Media</button><button type="button" data-tech-target="links">Links & errors</button><button type="button" data-tech-target="code">Scripts & resources</button></nav>' +
      '<div class="rsosesu-tech-panels">' +
      panel("content", "Snippet", "Keywords & descriptions", snippetRows.length, techTable(["Type", "Content", "Assessment"], snippetRows), "snippet data") +
      panel("content", "Document structure", "Headings H1–H6", headingRows.length, techTable(["Level", "Content"], headingRows), "headings") +
      panel("content", "HTML Head", "Meta tags", metaRows.length, techTable(["Name", "Property", "Content"], metaRows), "Meta tags") +
      panel("media", "Media", "Images", imageRows.length, techTable(["File", "Title", "ALT text", "Dimensions"], imageRows), "Images") +
      panel("media", "Media", "Videos", videoRows.length, techTable(["Title", "Description", "Poster", "Sources"], videoRows), "Videos") +
      panel("links", "Links", "Anchors & link errors", anchors.length, techTable(["Target", "Text / frequency", "Status", "Error"], anchorRows), "Anchors", anchors.length ? '<div class="rsosesu-link-filters"><button class="is-active" type="button" data-link-status="all">All (' + anchors.length + ')</button><button type="button" data-link-status="critical">Errors only (' + brokenAnchors.length + ')</button></div>' : "") +
      panel("links", "Resources", "Link tags", linkRows.length, techTable(["Href", "Rel", "Language"], linkRows), "Link tags") +
      panel("code", "Code", "Scripts & content", scriptRows.length, techTable(["Source", "Type", "Attributes", "Inline content"], scriptRows), "Scripts") +
      '</div></section>';
  }

  function icon(status) {
    var meta = statusMeta(status);
    return '<span class="rsosesu-status-icon rsosesu-status-icon--' + status + '" aria-label="' + meta.label + '">' + meta.icon + "</span>";
  }

  function errorView(error, retry) {
    root.innerHTML = '<section class="rsosesu-modern-error"><span class="dashicons dashicons-warning"></span><h1>Analysis unavailable</h1><p>' + escapeHtml(error.message || error) + '</p><button class="rsosesu-modern-button rsosesu-modern-button--primary" type="button">Try again</button></section>';
    root.querySelector("button").addEventListener("click", retry);
  }

  function showToast(message, status) {
    var oldToast = document.querySelector(".rsosesu-export-toast");
    if (oldToast) oldToast.remove();
    var toast = document.createElement("div");
    toast.className = "rsosesu-export-toast rsosesu-export-toast--" + (status || "good");
    toast.setAttribute("role", "status");
    toast.textContent = message;
    document.body.appendChild(toast);
    window.setTimeout(function () { toast.classList.add("is-visible"); }, 10);
    window.setTimeout(function () { toast.classList.remove("is-visible"); window.setTimeout(function () { toast.remove(); }, 200); }, 4200);
  }

  function closeMetadataDialog(dialog) {
    if (!dialog) return;
    if (dialog.open && typeof dialog.close === "function") dialog.close();
    dialog.remove();
  }

  function descriptionLengthAssessment(value) {
    var length = Array.from(String(value || "")).length;
    return '<small class="rsosesu-description-assessment">' + length + ' characters</small>';
  }

  function openMetadataSuggestion(postId, onApplied, forceRefresh) {
    var existing = document.getElementById("rsosesu-metadata-suggestion-dialog");
    if (existing) existing.remove();
    var dialog = document.createElement("dialog");
    dialog.id = "rsosesu-metadata-suggestion-dialog";
    dialog.className = "rsosesu-metadata-dialog";
    dialog.innerHTML = '<div class="rsosesu-metadata-dialog__panel"><header><div><span>Metadata assistant</span><h2>Review SEO metadata</h2></div><button type="button" data-meta-close aria-label="Close"><span class="dashicons dashicons-no-alt"></span></button></header><div class="rsosesu-metadata-dialog__body"><div class="rsosesu-metadata-dialog__loading"><span class="rsosesu-button-spinner"></span> Creating suggestions from the page content …</div></div></div>';
    document.body.appendChild(dialog);
    dialog.querySelector("[data-meta-close]").addEventListener("click", function () { closeMetadataDialog(dialog); });
    dialog.addEventListener("click", function (event) { if (event.target === dialog) closeMetadataDialog(dialog); });
    if (typeof dialog.showModal === "function") dialog.showModal(); else dialog.setAttribute("open", "open");

    request("meta-generation-preview", { method: "POST", body: JSON.stringify({ post_id: Number(postId), regenerate: Boolean(forceRefresh) }) }).then(function (preview) {
      var current = preview.current || {};
      var suggested = preview.suggested || {};
      var changed = preview.changed || {};
      var missing = preview.missing || {};
      var alternatives = preview.alternatives || {};
      var body = dialog.querySelector(".rsosesu-metadata-dialog__body");
      var suggestionEngine = preview.suggestion_engine === "ai" ? t("AI generated") : t("Rule based");
      var fallbackMessage = preview.ai_fallback && preview.ai_fallback.message ? " " + escapeHtml(preview.ai_fallback.message) : "";
      var fallbackNotice = preview.ai_fallback ? '<div class="notice notice-warning inline"><p><strong>AI suggestions are currently unavailable. Rule-based recommendations are shown instead.</strong>' + fallbackMessage + '</p></div>' : "";
      function variantMarkup(field) {
        var choices = [suggested[field] || ""].concat(Array.isArray(alternatives[field]) ? alternatives[field] : []).filter(Boolean);
        if (choices.length < 2) return "";
        return '<label class="rsosesu-variant-select">Choose variant<select data-meta-variant="' + field + '">' + choices.map(function (choice) { return '<option value="' + escapeHtml(choice) + '">' + escapeHtml(choice) + '</option>'; }).join("") + '</select></label>';
      }
      body.innerHTML = fallbackNotice + '<p class="rsosesu-metadata-dialog__intro"><strong>' + suggestionEngine + '.</strong> The suggestions use the page title, headings, taxonomy and meaningful content terms. Review each value before applying it.</p>' +
        '<form><article class="rsosesu-metadata-proposal ' + (changed.title ? "has-change" : "is-unchanged") + '"><label><input type="checkbox" name="apply_title" ' + (changed.title && missing.title ? "checked" : "") + ' ' + (!changed.title ? "disabled" : "") + '><strong>Apply SEO title</strong>' + (!changed.title ? '<span>No change needed</span>' : "") + '</label><div><section><small>Current</small><p>' + escapeHtml(current.title || "Uses the page title") + '</p></section><section><small>Proposed</small><p data-meta-proposed="title">' + escapeHtml(suggested.title || "No reliable suggestion available") + '</p>' + variantMarkup("title") + '</section></div></article>' +
        '<article class="rsosesu-metadata-proposal ' + (changed.description ? "has-change" : "is-unchanged") + '"><label><input type="checkbox" name="apply_description" ' + (changed.description && missing.description ? "checked" : "") + ' ' + (!changed.description ? "disabled" : "") + '><strong>Apply meta description</strong>' + (!changed.description ? '<span>No change needed</span>' : "") + '</label><div><section><small>Current</small><p>' + escapeHtml(current.description || "Not set") + '</p>' + descriptionLengthAssessment(current.description) + '</section><section><small>Proposed</small><p data-meta-proposed="description">' + escapeHtml(suggested.description || "No reliable suggestion available") + '</p>' + descriptionLengthAssessment(suggested.description) + variantMarkup("description") + '</section></div></article>' +
        '<article class="rsosesu-metadata-proposal ' + (changed.keywords ? "has-change" : "is-unchanged") + '"><label><input type="checkbox" name="apply_keywords" ' + (changed.keywords && missing.keywords ? "checked" : "") + ' ' + (!changed.keywords ? "disabled" : "") + '><strong>Apply focus keywords</strong>' + (!changed.keywords ? '<span>No change needed</span>' : "") + '</label><div><section><small>Current</small><p>' + escapeHtml(current.keywords || "Not set") + '</p></section><section><small>Proposed</small><p data-meta-proposed="keywords">' + escapeHtml(suggested.keywords || "No reliable suggestion available") + '</p>' + variantMarkup("keywords") + '</section></div></article>' +
        '<footer>' + (preview.ai_enabled ? '<button type="button" class="button" data-meta-regenerate>Generate new variants</button>' : '') + '<button type="button" class="button" data-meta-close-secondary>Cancel</button><button type="submit" class="button button-primary" ' + (!changed.title && !changed.description && !changed.keywords ? "disabled" : "") + '>Apply selected metadata</button></footer></form>';
      body.querySelector("[data-meta-close-secondary]").addEventListener("click", function () { closeMetadataDialog(dialog); });
      var regenerate = body.querySelector("[data-meta-regenerate]");
      if (regenerate) regenerate.addEventListener("click", function () { closeMetadataDialog(dialog); openMetadataSuggestion(postId, onApplied, true); });
      body.querySelectorAll("[data-meta-variant]").forEach(function (select) {
        select.addEventListener("change", function () {
          var field = select.getAttribute("data-meta-variant");
          suggested[field] = select.value;
          var target = body.querySelector('[data-meta-proposed="' + field + '"]');
          if (target) target.textContent = select.value;
        });
      });
      body.querySelector("form").addEventListener("submit", function (event) {
        event.preventDefault();
        var form = event.currentTarget;
        var submit = form.querySelector('[type="submit"]');
        var applyTitle = form.elements.apply_title.checked;
        var applyDescription = form.elements.apply_description.checked;
        var applyKeywords = form.elements.apply_keywords.checked;
        if (!applyTitle && !applyDescription && !applyKeywords) {
          showToast("Select at least one changed metadata field.", "warning");
          return;
        }
        submit.disabled = true;
        submit.innerHTML = '<span class="rsosesu-button-spinner"></span> Applying …';
        request("meta-generation-apply", {
          method: "POST",
          body: JSON.stringify({
            post_id: Number(postId), expected_hash: preview.expected_hash,
            apply_title: applyTitle, apply_description: applyDescription, apply_keywords: applyKeywords,
            title: suggested.title || "",
            description: suggested.description || "", keywords: suggested.keywords || "",
            suggestion_engine: preview.suggestion_engine || "rules"
          })
        }).then(function (result) {
          closeMetadataDialog(dialog);
          showToast((result.fields || []).join(" and ") + " applied.", "good");
          if (typeof onApplied === "function") onApplied(result);
        }).catch(function (error) {
          submit.disabled = false;
          submit.textContent = "Apply selected metadata";
          showToast(error.message || "Metadata could not be applied.", "critical");
        });
      });
    }).catch(function (error) {
      dialog.querySelector(".rsosesu-metadata-dialog__body").innerHTML = '<div class="notice notice-error inline"><p>' + escapeHtml(error.message || "Suggestions could not be generated.") + '</p></div><footer><button type="button" class="button" data-meta-error-close>Close</button></footer>';
      dialog.querySelector("[data-meta-error-close]").addEventListener("click", function () { closeMetadataDialog(dialog); });
    });
  }

  function exportReport(format, postIds, button) {
    var label = button ? button.innerHTML : "";
    var payload = { event: "generate-" + format };
    if (Array.isArray(postIds) && postIds.length) payload.post_ids = postIds.map(Number);
    if (button) {
      button.disabled = true;
      button.innerHTML = '<span class="rsosesu-button-spinner"></span> Creating …';
    }
    return request("event", { method: "POST", body: JSON.stringify(payload) }).then(function (response) {
      if (!response || !response.download_url) throw new Error("The download link was not generated.");
      var download = document.createElement("a");
      download.href = response.download_url;
      download.download = response.filename || ("rsosesu-crawler." + format);
      document.body.appendChild(download);
      download.click();
      download.remove();
      showToast((response.filename || format.toUpperCase()) + " was created.", "good");
    }).catch(function (error) {
      showToast(error.message || "Export failed.", "critical");
    }).finally(function () {
      if (button) {
        button.disabled = false;
        button.innerHTML = label;
        updateExportControls();
      }
    });
  }

  function detailsView(data, options) {
    options = options || {};
    var criteria = apiCriteria(data);
    var issues = normalizeIssues(data);
    var score = scoreFor(data);
    var title = stripHtml(valueOf(data.post_title, options.title || "Untitled content"));
    var postRef = String(data.post_ref || options.post_ref || data.post_id || options.post_id || "");
    var postId = /^\d+$/.test(postRef) ? Number(postRef) : 0;
    var permalink = data.post_permalink || options.permalink || "";
    var editUrl = data.post_edit_url || options.edit_url || "";
    var counts = criteria.reduce(function (acc, item) { acc[item.status] = (acc[item.status] || 0) + 1; return acc; }, {});
    var centralSummary = data.premium_criteria_summary || data.criteria_summary || {};
    var centralHealth = ["critical", "warning", "good"].indexOf(centralSummary.health) !== -1 ? centralSummary.health : "warning";
    var categories = criteria.map(function (item) { return item.category; }).filter(function (value, index, all) { return all.indexOf(value) === index; });
    var issueHtml = issues.length ? issues.map(function (issue) {
      return '<article class="rsosesu-priority-item rsosesu-priority-item--' + issue.severity + '">' + icon(issue.severity) + '<div><strong>' + escapeHtml(issue.title) + '</strong>' + (issue.message ? '<p>' + escapeHtml(issue.message) + '</p>' : "") + '</div></article>';
    }).join("") : '<div class="rsosesu-empty-state"><span>✓</span><strong>No additional premium issues</strong><p>The complete rule-based detailed check remains visible below.</p></div>';

    root.innerHTML = '<div class="rsosesu-modern-shell">' +
      '<header class="rsosesu-modern-hero"><div class="rsosesu-modern-hero__top">' +
      (options.back === false ? '<span class="rsosesu-eyebrow"><i></i> RSO Premium Intelligence</span>' : '<a class="rsosesu-back-link" href="admin.php?page=rsosesu_crawler"><span class="dashicons dashicons-arrow-left-alt2"></span> All Crawls</a>') +
      '<div class="rsosesu-modern-actions">' + (options.back === false ? '<a href="admin.php?page=rsosesu_premium_analysis">New analysis</a>' : "") + (postId ? '<button class="rsosesu-detail-export" type="button" data-export-format="pdf">PDF</button><button class="rsosesu-detail-export" type="button" data-export-format="xml">XML</button>' : "") + (permalink ? '<a href="' + escapeHtml(permalink) + '" target="_blank" rel="noopener">Open page ↗</a>' : "") + (editUrl ? '<a class="rsosesu-modern-button rsosesu-modern-button--light" href="' + escapeHtml(editUrl) + '">Edit</a>' : "") + '</div></div>' +
      '<div class="rsosesu-modern-hero__main"><div><span class="rsosesu-eyebrow"><i></i> Premium page analysis</span><h1>' + escapeHtml(title) + '</h1>' + (permalink ? '<p class="rsosesu-modern-url">' + escapeHtml(permalink) + '</p>' : "") + '</div>' +
      '<div class="rsosesu-score-ring" style="--rsosesu-score:' + (score * 3.6) + 'deg"><div><strong>' + score + '</strong><span>/ 100</span></div></div></div>' +
      '<div class="rsosesu-hero-stats"><div><strong>' + (counts.critical || 0) + '</strong><span>Critical</span></div><div><strong>' + (counts.warning || 0) + '</strong><span>Improve</span></div><div><strong>' + (counts.good || 0) + '</strong><span>Passed</span></div><div><strong>' + criteria.length + '</strong><span>criteria</span></div></div></header>' +
      '<div class="rsosesu-detail-layout"><main>' +
      '<section class="rsosesu-section-card"><div class="rsosesu-section-heading"><div><span class="rsosesu-section-kicker">Priorities</span><h2>What makes the biggest difference now</h2></div><span class="rsosesu-count-badge">' + issues.length + ' premium notices</span></div><div class="rsosesu-priority-list">' + issueHtml + '</div></section>' +
      '<section class="rsosesu-section-card"><div class="rsosesu-section-heading"><div><span class="rsosesu-section-kicker">Complete check</span><h2>' + criteria.length + ' quality criteria</h2></div></div>' +
      '<div class="rsosesu-criteria-filters"><button class="is-active" data-category="all">All</button>' + categories.map(function (category) { return '<button data-category="' + escapeHtml(category) + '">' + escapeHtml(category) + '</button>'; }).join("") + '</div>' +
      '<div class="rsosesu-criteria-grid">' + criteria.map(function (item) {
        return '<article class="rsosesu-criterion" data-category="' + escapeHtml(item.category) + '">' + icon(item.status) + '<div class="rsosesu-criterion__body"><span>' + escapeHtml(item.category) + '</span><h3>' + escapeHtml(item.title) + '</h3><strong>' + escapeHtml(item.value) + '</strong><p>' + escapeHtml(item.hint) + '</p></div></article>';
      }).join("") + '</div></section></main>' +
      '<aside><section class="rsosesu-side-card"><span class="rsosesu-section-kicker">Assessment</span><h2>' + (centralHealth === "good" ? "Strong foundation" : centralHealth === "warning" ? "Good potential" : "Action required") + '</h2><p>' + (centralHealth === "good" ? "The page meets many core quality criteria. Keep an eye on warnings and technical details." : centralHealth === "warning" ? "The key foundations are in place. Address critical items first, followed by warnings." : "Start with critical snippet, structure, and indexing issues before refining the details.") + '</p><div class="rsosesu-mini-progress"><span style="width:' + score + '%"></span></div></section>' +
      (postId ? '<section class="rsosesu-side-card rsosesu-metadata-review-card"><span class="rsosesu-section-kicker">Metadata assistant</span><h2>Description & keywords</h2><p>Generate logical suggestions from this page and review current and proposed values before applying them.</p><button class="rsosesu-modern-button rsosesu-modern-button--primary rsosesu-review-metadata" type="button">Review suggestions</button></section>' : '') +
      '<section class="rsosesu-side-card"><span class="rsosesu-section-kicker">Recommended workflow</span><ol class="rsosesu-next-steps"><li><span>01</span><div><strong>Critical issues</strong><p>Indexing and missing core elements.</p></div></li><li><span>02</span><div><strong>Strengthen relevance</strong><p>Snippet, keywords, and content depth.</p></div></li><li><span>03</span><div><strong>Refine technical SEO</strong><p>Links, media, schema, and speed.</p></div></li></ol></section></aside></div>' + technicalDetails(data) + '</div>';

    root.querySelectorAll(".rsosesu-criteria-filters button").forEach(function (button) {
      button.addEventListener("click", function () {
        root.querySelectorAll(".rsosesu-criteria-filters button").forEach(function (item) { item.classList.remove("is-active"); });
        button.classList.add("is-active");
        root.querySelectorAll(".rsosesu-criterion").forEach(function (card) {
          card.hidden = button.dataset.category !== "all" && card.dataset.category !== button.dataset.category;
        });
      });
    });
    root.querySelectorAll(".rsosesu-detail-export").forEach(function (button) {
      button.addEventListener("click", function () { exportReport(button.dataset.exportFormat, [postId], button); });
    });
    var metadataButton = root.querySelector(".rsosesu-review-metadata");
    if (metadataButton) {
      metadataButton.addEventListener("click", function () {
        openMetadataSuggestion(postId, function () {
          request("seo?post_ref=" + encodeURIComponent(postRef) + "&refresh=" + Date.now(), { cache: "no-store" }).then(function (fresh) {
            detailsView(fresh, options);
          }).catch(function (error) {
            showToast("Metadata saved, but the open analysis could not be refreshed: " + error.message, "warning");
          });
        });
      });
    }
    root.querySelectorAll(".rsosesu-tech-tabs button").forEach(function (button) {
      button.addEventListener("click", function () {
        root.querySelectorAll(".rsosesu-tech-tabs button").forEach(function (item) { item.classList.remove("is-active"); });
        button.classList.add("is-active");
        root.querySelectorAll(".rsosesu-tech-panel").forEach(function (panel) {
          panel.hidden = button.dataset.techTarget !== "all" && panel.dataset.techPanel !== button.dataset.techTarget;
        });
      });
    });
    root.querySelectorAll(".rsosesu-link-filters button").forEach(function (button) {
      button.addEventListener("click", function () {
        var container = button.closest(".rsosesu-tech-panel");
        container.querySelectorAll(".rsosesu-link-filters button").forEach(function (item) { item.classList.remove("is-active"); });
        button.classList.add("is-active");
        container.querySelectorAll("tbody tr").forEach(function (row) {
          row.hidden = button.dataset.linkStatus !== "all" && row.dataset.status !== button.dataset.linkStatus;
        });
      });
    });
  }

  function rowHealth(row) {
    var summary = row.criteria_summary || {};
    return ["critical", "warning", "good"].indexOf(summary.health) !== -1 ? summary.health : "info";
  }

  function metaFlag(value) {
    return Boolean(valueOf(value, false));
  }

  function updateMetaHelper(status) {
    var helper = root.querySelector(".rsosesu-meta-helper");
    if (!helper) return;
    var missing = Number(status.posts || 0);
    var descriptionCount = Number(status.missing_description || 0);
    var keywordCount = Number(status.missing_keywords || 0);
    var text = helper.querySelector(".rsosesu-meta-helper__status");
    var button = helper.querySelector(".rsosesu-meta-generate-all");
    text.textContent = t(missing
      ? missing + " items need help · " + descriptionCount + " descriptions · " + keywordCount + " keyword sets"
      : "All published posts and pages have a description and keywords.");
    button.disabled = missing === 0;
    button.innerHTML = missing
      ? '<span class="dashicons dashicons-update"></span> ' + escapeHtml(t("Complete all"))
      : '<span class="dashicons dashicons-yes-alt"></span> ' + escapeHtml(t("Everything complete"));
  }

  function loadMetaStatus() {
    return request("meta-generation-status").then(updateMetaHelper).catch(function (error) {
      var helper = root.querySelector(".rsosesu-meta-helper");
      if (!helper) return;
      helper.querySelector(".rsosesu-meta-helper__status").textContent = error.message;
      helper.querySelector(".rsosesu-meta-generate-all").disabled = true;
    });
  }

  function refreshCrawlerAfterMetadata() {
    // The server invalidates the affected analysis transients after saving.
    // Bypass the browser cache as well so this open table shows the new crawl.
    return request("seo?refresh=" + Date.now(), { cache: "no-store" }).then(tableView);
  }

  function runMetaGeneration() {
    var helper = root.querySelector(".rsosesu-meta-helper");
    if (!helper) return;
    var button = helper.querySelector(".rsosesu-meta-generate-all");
    var text = helper.querySelector(".rsosesu-meta-helper__status");
    var excluded = [];
    var processed = 0;
    var updated = 0;
    button.disabled = true;
    button.innerHTML = '<span class="rsosesu-button-spinner"></span> Processing …';

    function nextBatch() {
      return request("meta-generation", {
        method: "POST",
        body: JSON.stringify({ batch_size: 25, exclude_ids: excluded })
      }).then(function (result) {
        processed += Number(result.attempted || 0);
        updated += Number(result.updated || 0);
        (result.failed_ids || []).forEach(function (id) {
          id = Number(id);
          if (excluded.indexOf(id) === -1) excluded.push(id);
        });
        text.textContent = processed + " checked · " + updated + " updated" + (excluded.length ? " · " + excluded.length + " could not be generated" : "");
        if (!result.done && Number(result.attempted || 0) > 0) return nextBatch();

        button.innerHTML = '<span class="dashicons dashicons-yes-alt"></span> Completed';
        return refreshCrawlerAfterMetadata().catch(function (error) {
          showToast("Metadata saved, but the crawler could not be refreshed: " + error.message, "warning");
          return loadMetaStatus();
        });
      });
    }

    nextBatch().catch(function (error) {
      text.textContent = "Process interrupted: " + error.message + ". Previously saved values remain unchanged.";
      button.disabled = false;
      button.innerHTML = '<span class="dashicons dashicons-update"></span> Continue';
    });
  }

  function runSingleMetaGeneration(button, postId) {
    openMetadataSuggestion(postId, function () {
      refreshCrawlerAfterMetadata().catch(function (error) {
        showToast("Metadata saved, but the crawler could not be refreshed: " + error.message, "warning");
        return loadMetaStatus();
      });
    });
  }

  function tableView(rows) {
    state.rows = (Array.isArray(rows) ? rows : []).map(function (row) {
      return Object.assign({}, row, {
        title: stripHtml(row && row.title || ""),
        type: stripHtml(row && row.type || "content")
      });
    });
    var types = state.rows.map(function (row) { return row.type || "content"; }).filter(function (value, index, all) { return all.indexOf(value) === index; }).sort();
    var average = state.rows.filter(function (row) { return row.score !== null && row.score !== "" && Number.isFinite(Number(row.score)); });
    average = average.length ? Math.round(average.reduce(function (sum, row) { return sum + Number(row.score); }, 0) / average.length) : 0;
    var critical = state.rows.filter(function (row) { return rowHealth(row) === "critical"; }).length;
    var healthy = state.rows.filter(function (row) { return rowHealth(row) === "good"; }).length;
    root.innerHTML = '<div class="rsosesu-modern-shell"><header class="rsosesu-list-header"><div><span class="rsosesu-eyebrow"><i></i> Website Intelligence</span><h1>SEO Crawler</h1><p>Compare the quality of all published content—prioritized and ready to edit.</p></div><a class="rsosesu-modern-button rsosesu-modern-button--primary" href="admin.php?page=rsosesu_premium_analysis">Start premium analysis</a></header>' +
      '<section class="rsosesu-meta-helper"><div><span class="rsosesu-section-kicker">RSO metadata assistant</span><h2>Automatically complete missing metadata</h2><p class="rsosesu-meta-helper__status" aria-live="polite">Loading status …</p><small>Rule-based generation runs securely through the RSG API. Existing values are never overwritten.</small></div><button class="rsosesu-modern-button rsosesu-modern-button--primary rsosesu-meta-generate-all" type="button" disabled>Loading status …</button></section>' +
      '<section class="rsosesu-overview-grid"><article><span>Analyzed pages</span><strong>' + state.rows.length + '</strong><small>published content</small></article><article><span>Average quality score</span><strong>' + (average || "–") + '</strong><small>out of 100 points</small></article><article class="is-critical"><span>Critical issues</span><strong>' + critical + '</strong><small>address first</small></article><article class="is-good"><span>Healthy pages</span><strong>' + healthy + '</strong><small>strong foundation</small></article></section>' +
      '<section class="rsosesu-table-card"><div class="rsosesu-table-toolbar"><label class="rsosesu-search"><span class="dashicons dashicons-search"></span><input type="search" placeholder="Search title, URL, or ID …" aria-label="Search crawler"></label><div class="rsosesu-filter-group"><select aria-label="Content type"><option value="all">All Content typeen</option>' + types.map(function (type) { return '<option value="' + escapeHtml(type) + '">' + escapeHtml(type) + '</option>'; }).join("") + '</select><select aria-label="Quality status"><option value="all">All Status</option><option value="critical">Critical</option><option value="warning">Improve</option><option value="good">Good</option></select><select aria-label="Sort order"><option value="score-asc">Lowest score first</option><option value="score-desc">Highest score first</option><option value="title">Title A–Z</option></select></div></div>' +
      '<div class="rsosesu-export-bar"><label><input class="rsosesu-select-visible" type="checkbox"> Select visible posts</label><strong><span class="rsosesu-selected-count">0</span> selected</strong><div class="rsosesu-export-actions"><button type="button" data-export-scope="selection" data-export-format="pdf" disabled><span class="dashicons dashicons-pdf"></span> Selection PDF</button><button type="button" data-export-scope="selection" data-export-format="xml" disabled><span class="dashicons dashicons-media-code"></span> Selection XML</button><i></i><button type="button" data-export-scope="all" data-export-format="pdf">All posts as PDF</button><button type="button" data-export-scope="all" data-export-format="xml">All posts as XML</button></div></div>' +
      '<div class="rsosesu-table-result" aria-live="polite"></div><div class="rsosesu-table-scroll"><table class="rsosesu-modern-table"><thead><tr><th class="rsosesu-check-column"><span class="screen-reader-text">Selection</span></th><th>Page</th><th>Quality</th><th>Metadata</th><th>Content</th><th>Structure</th><th>Media & Links</th><th><span class="screen-reader-text">Actions</span></th></tr></thead><tbody></tbody></table></div></section></div>';
    var inputs = root.querySelectorAll(".rsosesu-table-toolbar input, .rsosesu-table-toolbar select");
    inputs[0].addEventListener("input", function () { state.query = this.value.toLowerCase().trim(); renderRows(); });
    inputs[1].addEventListener("change", function () { state.type = this.value; renderRows(); });
    inputs[2].addEventListener("change", function () { state.health = this.value; renderRows(); });
    inputs[3].addEventListener("change", function () { state.sort = this.value; renderRows(); });
    root.querySelector(".rsosesu-select-visible").addEventListener("change", function () {
      var shouldSelect = this.checked;
      state.visibleIds.forEach(function (id) {
        var position = state.selected.indexOf(id);
        if (shouldSelect && position === -1) state.selected.push(id);
        if (!shouldSelect && position !== -1) state.selected.splice(position, 1);
      });
      renderRows();
    });
    root.querySelectorAll(".rsosesu-export-actions button").forEach(function (button) {
      button.addEventListener("click", function () {
        var ids = button.dataset.exportScope === "selection" ? state.selected.slice() : null;
        exportReport(button.dataset.exportFormat, ids, button);
      });
    });
    root.querySelector(".rsosesu-meta-generate-all").addEventListener("click", runMetaGeneration);
    renderRows();
    loadMetaStatus();
  }

  function renderRows() {
    var rows = state.rows.filter(function (row) {
      var haystack = [row.title, row.permalink, row.post_ref || row.post_id].join(" ").toLowerCase();
      return (!state.query || haystack.indexOf(state.query) !== -1) && (state.type === "all" || row.type === state.type) && (state.health === "all" || rowHealth(row) === state.health);
    }).sort(function (a, b) {
      if (state.sort === "title") return String(a.title).localeCompare(String(b.title), "en");
      var aScore = a.score !== null && a.score !== "" && Number.isFinite(Number(a.score)) ? Number(a.score) : -1;
      var bScore = b.score !== null && b.score !== "" && Number.isFinite(Number(b.score)) ? Number(b.score) : -1;
      return state.sort === "score-desc" ? bScore - aScore : aScore - bScore;
    });
    var tbody = root.querySelector(".rsosesu-modern-table tbody");
    state.visibleIds = rows.filter(function (row) {
      var ref = String(row.post_ref || row.post_id);
      return /^\d+$/.test(ref);
    }).map(function (row) { return String(row.post_ref || row.post_id); });
    root.querySelector(".rsosesu-table-result").textContent = rows.length + " of " + state.rows.length + " pages";
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="8"><div class="rsosesu-table-empty"><span class="dashicons dashicons-search"></span><strong>No matching pages</strong><p>Change the search or filters.</p></div></td></tr>';
      updateExportControls();
      return;
    }
    tbody.innerHTML = rows.map(function (row) {
      var rowRef = String(row.post_ref || row.post_id || "");
      var isHomepage = rowRef === "home";
      var isTerm = rowRef.startsWith("category:") || rowRef.startsWith("term:");
      var isArchive = rowRef.startsWith("archive:");
      var isExportable = /^\d+$/.test(rowRef);
      var health = rowHealth(row);
      var hasScore = row.score !== null && row.score !== "" && Number.isFinite(Number(row.score));
      var score = hasScore ? Math.round(Number(row.score)) : "–";
      var headings = Number(row.count_h1 || 0) + Number(row.count_h2 || 0) + Number(row.count_h3 || 0);
      var hasDescription = metaFlag(row.has_description);
      var hasKeywords = metaFlag(row.has_keywords);
      var missingMetaLabel = !hasDescription && !hasKeywords ? "Add description & keywords" : (!hasDescription ? "Add description" : "Add keywords");
      var isSelected = state.selected.indexOf(rowRef) !== -1;
      return '<tr class="' + (isSelected ? 'is-selected' : '') + '"><td class="rsosesu-check-column"><input class="rsosesu-row-check" type="checkbox" value="' + escapeHtml(rowRef) + '" aria-label="' + escapeHtml(row.title) + ' select" ' + (isSelected ? 'checked' : '') + (!isExportable ? ' disabled' : '') + '></td><td><div class="rsosesu-page-cell"><span class="rsosesu-type-icon">' + escapeHtml(String(row.type || "P").charAt(0).toUpperCase()) + '</span><div><a href="' + escapeHtml(row.more_info_url) + '">' + escapeHtml(row.title || "Untitled") + '</a><span>' + escapeHtml(row.permalink || "ID " + row.post_id) + '</span><small>' + escapeHtml(row.type || "Content") + (isHomepage ? ' · Homepage' : isTerm ? ' · Term ID ' + Number(row.post_id) : isArchive ? ' · Archive' : ' · ID ' + Number(row.post_id)) + '</small></div></div></td>' +
        '<td><div class="rsosesu-table-score"><strong class="rsosesu-table-score--' + health + '">' + score + '</strong><div><span>' + statusMeta(health).label + '</span><small>' + Number(row.issues_count || 0) + ' notices</small></div></div></td>' +
        '<td><div class="rsosesu-meta-state"><span class="' + (hasDescription ? 'is-good' : 'is-missing') + '">Description</span>' + (!isExportable ? '<span>Keywords: not used</span>' : '<span class="' + (hasKeywords ? 'is-good' : 'is-missing') + '">Keywords</span>') + '</div></td>' +
        '<td><strong class="rsosesu-cell-value">' + Number(row.count_word || 0).toLocaleString("en-US") + '</strong><small>Words</small></td>' +
        '<td><strong class="rsosesu-cell-value">' + headings + '</strong><small>' + Number(row.count_h1 || 0) + ' H1 · ' + Number(row.count_h2 || 0) + ' H2</small></td>' +
        '<td><strong class="rsosesu-cell-value">' + Number(row.count_image || 0) + ' / ' + Number(row.count_link || 0) + '</strong><small>Images / Links</small></td>' +
        '<td><div class="rsosesu-row-actions"><a href="' + escapeHtml(row.more_info_url) + '" aria-label="Details for ' + escapeHtml(row.title) + '">Analyze</a>' + (isExportable && (!hasDescription || !hasKeywords) ? '<button class="rsosesu-row-meta" type="button" data-post-id="' + Number(row.post_id) + '"><span class="dashicons dashicons-update"></span>' + escapeHtml(missingMetaLabel) + '</button>' : '') + (isExportable ? '<button class="rsosesu-icon-button rsosesu-row-export" type="button" data-export-format="pdf" data-post-id="' + Number(row.post_id) + '" aria-label="Export PDF">PDF</button><button class="rsosesu-icon-button rsosesu-row-export" type="button" data-export-format="xml" data-post-id="' + Number(row.post_id) + '" aria-label="Export XML">XML</button>' : '') + (isHomepage ? '' : '<a class="rsosesu-icon-button" href="' + escapeHtml(row.edit_url) + '" aria-label="Edit"><span class="dashicons dashicons-edit"></span></a>') + '</div></td></tr>';
    }).join("");
    tbody.querySelectorAll(".rsosesu-row-check").forEach(function (checkbox) {
      checkbox.addEventListener("change", function () {
        var id = String(this.value);
        var position = state.selected.indexOf(id);
        if (this.checked && position === -1) state.selected.push(id);
        if (!this.checked && position !== -1) state.selected.splice(position, 1);
        renderRows();
      });
    });
    tbody.querySelectorAll(".rsosesu-row-export").forEach(function (button) {
      button.addEventListener("click", function () { exportReport(button.dataset.exportFormat, [Number(button.dataset.postId)], button); });
    });
    tbody.querySelectorAll(".rsosesu-row-meta").forEach(function (button) {
      button.addEventListener("click", function () { runSingleMetaGeneration(button, Number(button.dataset.postId)); });
    });
    updateExportControls();
  }

  function updateExportControls() {
    if (!crawlerRoot || root.dataset.mode !== "table") return;
    var count = root.querySelector(".rsosesu-selected-count");
    if (count) count.textContent = state.selected.length;
    root.querySelectorAll('[data-export-scope="selection"]').forEach(function (button) { button.disabled = state.selected.length === 0; });
    var visibleToggle = root.querySelector(".rsosesu-select-visible");
    if (visibleToggle) {
      var selectedVisible = state.visibleIds.filter(function (id) { return state.selected.indexOf(id) !== -1; }).length;
      visibleToggle.checked = state.visibleIds.length > 0 && selectedVisible === state.visibleIds.length;
      visibleToggle.indeterminate = selectedVisible > 0 && selectedVisible < state.visibleIds.length;
    }
  }

  function premiumPicker(posts, forceRender) {
    if (!forceRender && root.dataset.rsosesuView === "premium-picker" && root.querySelector("#rsosesu-premium-post")) {
      return;
    }
    posts = (Array.isArray(posts) ? posts : []).map(function (post) {
      return Object.assign({}, post, {
        title: stripHtml(post && post.title || ""),
        type: stripHtml(post && post.type || "")
      });
    });
    var postOptions = posts.map(function (post) {
      var value = String(post.post_ref || post.post_id);
      var label = (post.title || "Untitled") + " · " + post.type;
      return '<button type="button" role="option" aria-selected="false" data-value="' + escapeHtml(value) + '">' + escapeHtml(label) + '</button>';
    }).join("");
    root.dataset.rsosesuView = "premium-picker";
    root.innerHTML = '<div class="rsosesu-modern-shell"><header class="rsosesu-list-header rsosesu-list-header--premium"><div><span class="rsosesu-eyebrow"><i></i> RSO Premium Intelligence</span><h1>Premium SEO Analysis</h1><p>Run an in-depth analysis of individual content for relevance, structure, technical SEO, media, and performance.</p></div><div class="rsosesu-premium-mark"><span class="dashicons dashicons-chart-area"></span></div></header>' +
      '<section class="rsosesu-analyse-launcher"><div><span class="rsosesu-section-kicker">New analysis</span><h2>Which content would you like to improve?</h2><p>Select a published page. A fresh analysis turns the findings into clear priorities.</p></div><div class="rsosesu-launcher-form"><label id="rsosesu-premium-post-label">Select content</label><div class="rsosesu-premium-select"><button id="rsosesu-premium-post" class="rsosesu-premium-select__trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="rsosesu-premium-post-label rsosesu-premium-post-value" aria-controls="rsosesu-premium-post-options"><span id="rsosesu-premium-post-value">Please select …</span><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button><div id="rsosesu-premium-post-options" class="rsosesu-premium-select__options" role="listbox" aria-labelledby="rsosesu-premium-post-label" hidden>' + postOptions + '</div></div><button class="rsosesu-modern-button rsosesu-modern-button--primary" data-rsosesu-premium-start type="button" disabled>Start analysis <span>→</span></button></div></section>' +
      '<section class="rsosesu-premium-benefits"><article><span class="dashicons dashicons-search"></span><h3>Snippet & Relevance</h3><p>Title, description, keywords, and content depth working together.</p></article><article><span class="dashicons dashicons-editor-ol"></span><h3>Structure & Media</h3><p>Heading hierarchy, image ALT coverage, and internal link signals.</p></article><article><span class="dashicons dashicons-performance"></span><h3>Technical & Performance</h3><p>Canonical URLs, indexability, schema, link errors, and response times.</p></article><article><span class="dashicons dashicons-flag"></span><h3>Clear priorities</h3><p>Critical items first, followed by opportunities with the greatest impact.</p></article></section></div>';
    var picker = root.querySelector(".rsosesu-premium-select");
    var trigger = picker.querySelector(".rsosesu-premium-select__trigger");
    var selectedLabel = trigger.querySelector("#rsosesu-premium-post-value");
    var options = picker.querySelector(".rsosesu-premium-select__options");
    var optionButtons = Array.prototype.slice.call(options.querySelectorAll('[role="option"]'));
    var startButton = root.querySelector("[data-rsosesu-premium-start]");
    var selectedValue = "";
    var outsideHandler = null;

    function closePicker(restoreFocus) {
      options.hidden = true;
      trigger.setAttribute("aria-expanded", "false");
      picker.classList.remove("is-open");
      if (outsideHandler) {
        document.removeEventListener("click", outsideHandler, true);
        outsideHandler = null;
      }
      if (restoreFocus) trigger.focus();
    }

    function openPicker() {
      options.hidden = false;
      trigger.setAttribute("aria-expanded", "true");
      picker.classList.add("is-open");
      outsideHandler = function (event) {
        if (!picker.contains(event.target)) closePicker(false);
      };
      document.addEventListener("click", outsideHandler, true);
    }

    trigger.addEventListener("click", function () {
      if (options.hidden) openPicker();
      else closePicker(false);
    });
    trigger.addEventListener("keydown", function (event) {
      if (event.key === "ArrowDown" || event.key === "ArrowUp") {
        event.preventDefault();
        if (options.hidden) openPicker();
        var target = event.key === "ArrowUp" ? optionButtons[optionButtons.length - 1] : optionButtons[0];
        if (target) target.focus();
      }
      if (event.key === "Escape" && !options.hidden) {
        event.preventDefault();
        closePicker(false);
      }
    });
    options.addEventListener("click", function (event) {
      var option = event.target.closest('[role="option"]');
      if (!option) return;
      selectedValue = String(option.dataset.value || "");
      selectedLabel.textContent = option.textContent;
      optionButtons.forEach(function (item) {
        item.setAttribute("aria-selected", item === option ? "true" : "false");
      });
      startButton.disabled = !selectedValue;
      closePicker(true);
    });
    options.addEventListener("keydown", function (event) {
      var current = optionButtons.indexOf(document.activeElement);
      var next = current;
      if (event.key === "ArrowDown") next = Math.min(optionButtons.length - 1, current + 1);
      else if (event.key === "ArrowUp") next = Math.max(0, current - 1);
      else if (event.key === "Home") next = 0;
      else if (event.key === "End") next = optionButtons.length - 1;
      else if (event.key === "Escape") {
        event.preventDefault();
        closePicker(true);
        return;
      } else return;
      event.preventDefault();
      if (optionButtons[next]) optionButtons[next].focus();
    });
    startButton.addEventListener("click", function () {
      var post = posts.find(function (item) { return String(item.post_ref || item.post_id) === selectedValue; });
      if (!post) return;
      startButton.disabled = true;
      startButton.innerHTML = '<span class="rsosesu-button-spinner"></span> Running analysis …';
      request("premium-analysis", { method: "POST", body: JSON.stringify({ post_ref: String(post.post_ref || post.post_id) }) }).then(function (response) {
        var analysis = response.analysis || response;
        var data = analysis.crawler || analysis;
        data.premium_score = analysis.score != null ? analysis.score : data.premium_score;
        data.premium_issues = analysis.issues || data.premium_issues || [];
        data.premium_criteria = analysis.criteria || data.criteria || [];
        data.premium_criteria_summary = analysis.criteria_summary || data.criteria_summary || {};
        data.premium_criteria_contract = analysis.criteria_contract || null;
        detailsView(data, Object.assign({ back: false }, post));
      }).catch(function (error) {
        if (error.code === "invalid_post") {
          showToast("This content no longer exists. The content list has been refreshed.", "warning");
          request("premium-posts").then(function (refreshedPosts) { premiumPicker(refreshedPosts, true); }).catch(function (refreshError) {
            errorView(refreshError, init);
          });
          return;
        }
        errorView(error, function () { premiumPicker(posts); });
      });
    });
  }

  function init() {
    if (premiumRoot) {
      request("premium-posts").then(premiumPicker).catch(function (error) { errorView(error, init); });
      return;
    }
    if (root.dataset.mode === "details") {
      request("seo?post_ref=" + encodeURIComponent(root.dataset.postRef)).then(function (data) { detailsView(data); }).catch(function (error) { errorView(error, init); });
      return;
    }
    request("seo").then(tableView).catch(function (error) { errorView(error, init); });
  }

  init();
})();
