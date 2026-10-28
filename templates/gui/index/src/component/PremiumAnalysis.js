import { useCallback, useEffect, useMemo, useState } from 'react';
import './PremiumAnalysis.css';

const METRIC_GROUPS = [
  {
    title: 'Content Quality',
    description: 'Copy depth, titles and heading structure',
    metrics: [
      ['Words', 'word_count'],
      ['Title Characters', 'title_length'],
      ['Description Characters', 'meta_description_length'],
      ['H1', 'h1_count'],
      ['H2', 'h2_count'],
      ['H3', 'h3_count'],
      ['H4', 'h4_count'],
      ['H5', 'h5_count'],
      ['H6', 'h6_count'],
    ],
  },
  {
    title: 'Links and Discovery',
    description: 'Internal paths, external references and crawl failures',
    metrics: [
      ['Internal Links', 'internal_links'],
      ['External Links', 'external_links'],
      ['Broken Internal Links', 'broken_internal_links'],
      ['Unchecked Links', 'unchecked_links'],
      ['Links without Text', 'links_without_text'],
    ],
  },
  {
    title: 'Media and Markup',
    description: 'Images, metadata and page resources',
    metrics: [
      ['Images', 'image_count'],
      ['Images without Alt', 'images_without_alt'],
      ['Meta Tags', 'meta_count'],
      ['Scripts', 'script_count'],
      ['Stylesheets', 'stylesheet_count'],
      ['Videos', 'video_count'],
    ],
  },
];

const displayValue = (value) => {
  if (value === null || value === undefined || value === '') {
    return '—';
  }
  return String(value);
};

const seconds = (value) => value === null || value === undefined || value === ''
  ? '—'
  : `${Number(value).toFixed(2)} s`;

const plainText = (value) => {
  const parsed = new DOMParser().parseFromString(String(value ?? ''), 'text/html');
  return (parsed.body.textContent || '').trim();
};

const severityClass = (severity) => {
  if (severity === 'warning') {
    return 'rsosesu-premium-severity-warning';
  }
  if (severity === 'notice') {
    return 'rsosesu-premium-severity-notice';
  }
  return 'rsosesu-premium-severity-info';
};

export default function PremiumAnalysis() {
  const restBase = window.rsosesu_object?.rest_api || process.env.REACT_APP_RSOSESU_REST_BASE || '';
  const token = window.rsosesu_object?.token || process.env.REACT_APP_TOKEN || '';
  const [posts, setPosts] = useState([]);
  const [selectedPostId, setSelectedPostId] = useState('');
  const [loadingPosts, setLoadingPosts] = useState(true);
  const [analyzing, setAnalyzing] = useState(false);
  const [error, setError] = useState('');
  const [result, setResult] = useState(null);
  const [completedAt, setCompletedAt] = useState('');

  const request = useCallback(async (path, options = {}) => {
    if (!restBase || !token) {
      throw new Error('The WordPress integration data is unavailable.');
    }

    const base = restBase.endsWith('/') ? restBase : `${restBase}/`;
    const response = await fetch(`${base}${path}`, {
      ...options,
      headers: {
        'X-WP-Nonce': token,
        ...(options.headers || {}),
      },
    });
    const body = await response.text();
    let data = null;
    try {
      data = body ? JSON.parse(body) : null;
    } catch (parseError) {
      throw new Error(response.ok ? 'The analysis service returned invalid JSON.' : `Request failed with HTTP ${response.status}.`);
    }

    if (!response.ok) {
      throw new Error(data?.message || data?.error?.message || `Request failed with HTTP ${response.status}.`);
    }
    return data;
  }, [restBase, token]);

  useEffect(() => {
    let active = true;
    setLoadingPosts(true);
    request('premium-posts')
      .then((data) => {
        if (!active) {
          return;
        }
        const availablePosts = (Array.isArray(data) ? data : []).map((post) => ({
          ...post,
          title: plainText(post?.title),
          type: plainText(post?.type),
        }));
        setPosts(availablePosts);
        setSelectedPostId(availablePosts.length ? String(availablePosts[0].post_id) : '');
        setError(availablePosts.length ? '' : 'No published content is available for analysis.');
      })
      .catch((requestError) => {
        if (active) {
          setError(requestError.message || 'The content list could not be loaded.');
        }
      })
      .finally(() => {
        if (active) {
          setLoadingPosts(false);
        }
      });

    return () => {
      active = false;
    };
  }, [request]);

  const activePost = useMemo(
    () => posts.find((post) => String(post.post_id) === selectedPostId) || null,
    [posts, selectedPostId]
  );

  const runAnalysis = async (event) => {
    event.preventDefault();
    if (!selectedPostId || analyzing) {
      return;
    }

    setAnalyzing(true);
    setError('');
    setResult(null);
    try {
      const analysis = await request('premium-analysis', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ post_id: Number(selectedPostId) }),
      });
      setResult(analysis);
      setCompletedAt(new Date().toLocaleTimeString());
    } catch (requestError) {
      setError(requestError.message || 'Premium analysis failed.');
    } finally {
      setAnalyzing(false);
    }
  };

  const metrics = result?.metrics || {};
  const issues = Array.isArray(result?.issues) ? result.issues : [];
  const score = Number.isFinite(Number(result?.score)) ? Number(result.score) : 0;
  const scoreTone = score >= 80 ? 'good' : score >= 55 ? 'medium' : 'poor';

  return (
    <div className="rsosesu-premium-shell">
      <section className="rsosesu-premium-hero">
        <div>
          <span className="rsosesu-premium-eyebrow">API-powered site intelligence</span>
          <h1>Premium SEO Analysis</h1>
          <p>Run a rendered-page and WordPress-content audit. Analysis rules execute on the licensed RSO API; this interface is delivered by the protected CDN.</p>
        </div>
        <span className="rsosesu-premium-live"><i aria-hidden="true" /> Licensed connection</span>
      </section>

      <form className="rsosesu-premium-toolbar" onSubmit={runAnalysis}>
        <label htmlFor="rsosesu-premium-post">Published post or page</label>
        <div className="rsosesu-premium-controls">
          <select
            id="rsosesu-premium-post"
            value={selectedPostId}
            disabled={loadingPosts || analyzing}
            onChange={(event) => {
              setSelectedPostId(event.target.value);
              setResult(null);
              setError('');
            }}
          >
            {loadingPosts && <option value="">Loading content…</option>}
            {!loadingPosts && posts.length === 0 && <option value="">No published content</option>}
            {posts.map((post) => (
              <option key={post.post_id} value={post.post_id}>
                {post.title || '(Untitled)'} · {post.type} #{post.post_id}
              </option>
            ))}
          </select>
          <button type="submit" className="button button-primary" disabled={!selectedPostId || analyzing || loadingPosts}>
            {analyzing ? 'Analyzing…' : 'Run premium analysis'}
          </button>
        </div>
        {activePost && (
          <div className="rsosesu-premium-actions">
            <a href={activePost.edit_url} target="_blank" rel="noreferrer">Edit WordPress content</a>
            <a href={activePost.details_url}>Open full crawler details</a>
            <a href={activePost.permalink} target="_blank" rel="noreferrer">View rendered page</a>
          </div>
        )}
      </form>

      {error && <div className="notice notice-error inline rsosesu-premium-notice"><p>{error}</p></div>}

      {analyzing && (
        <div className="rsosesu-premium-progress" role="status">
          <span /> Fetching the rendered page, checking links and applying premium SEO rules…
        </div>
      )}

      {!result && !analyzing && !error && (
        <section className="rsosesu-premium-empty">
          <strong>Ready for a complete audit</strong>
          <p>Select content and start the analysis to inspect on-page signals, heading hierarchy, metadata, media, links, response health and fetch performance.</p>
        </section>
      )}

      {result && (
        <div className="rsosesu-premium-results">
          <section className="rsosesu-premium-summary">
            <div className={`rsosesu-premium-score rsosesu-premium-score-${scoreTone}`} style={{ '--score': `${score * 3.6}deg` }}>
              <div><strong>{score}</strong><span>/100</span></div>
            </div>
            <div>
              <span className="rsosesu-premium-eyebrow">SEO health score</span>
              <h2>{score >= 80 ? 'Strong foundation' : score >= 55 ? 'Several improvements recommended' : 'High-priority work detected'}</h2>
              <p>{issues.length} prioritized {issues.length === 1 ? 'action' : 'actions'} · completed {completedAt}</p>
            </div>
          </section>

          <div className="rsosesu-premium-groups">
            {METRIC_GROUPS.map((group) => (
              <section className="rsosesu-premium-group" key={group.title}>
                <header><h2>{group.title}</h2><p>{group.description}</p></header>
                <div className="rsosesu-premium-metrics">
                  {group.metrics.map(([label, key]) => (
                    <div className="rsosesu-premium-metric" key={key}>
                      <span>{label}</span>
                      <strong>{displayValue(metrics[key])}</strong>
                    </div>
                  ))}
                </div>
              </section>
            ))}
          </div>

          <section className="rsosesu-premium-group">
            <header><h2>Indexability and Delivery</h2><p>Canonical directives, crawler response and server timing</p></header>
            <div className="rsosesu-premium-metrics rsosesu-premium-metrics-wide">
              <div className="rsosesu-premium-metric"><span>HTTP Status</span><strong>{displayValue(metrics.fetch_http_status)}</strong></div>
              <div className="rsosesu-premium-metric"><span>First Byte Time</span><strong>{seconds(metrics.fetch_first_byte_time)}</strong></div>
              <div className="rsosesu-premium-metric"><span>Total Fetch Time</span><strong>{seconds(metrics.fetch_total_time)}</strong></div>
              <div className="rsosesu-premium-metric"><span>Redirects</span><strong>{displayValue(metrics.fetch_redirect_count)}</strong></div>
              <div className="rsosesu-premium-metric"><span>Language</span><strong>{displayValue(metrics.language)}</strong></div>
              <div className="rsosesu-premium-metric"><span>Viewport</span><strong>{metrics.viewport ? 'Present' : 'Missing'}</strong></div>
              <div className="rsosesu-premium-metric rsosesu-premium-metric-long"><span>Canonical</span><strong>{displayValue(metrics.canonical)}</strong></div>
              <div className="rsosesu-premium-metric rsosesu-premium-metric-long"><span>Robots</span><strong>{metrics.robots || 'Standard'}</strong></div>
            </div>
            {metrics.fetch_error && <div className="rsosesu-premium-fetch-error">Fetch note: {metrics.fetch_error}</div>}
          </section>

          <section className="rsosesu-premium-group rsosesu-premium-issues">
            <header><h2>Prioritized Actions</h2><p>Recommendations are weighted into the health score</p></header>
            {issues.length === 0 ? (
              <div className="rsosesu-premium-all-good"><strong>No prioritized issues detected.</strong><span>Keep monitoring after content or theme changes.</span></div>
            ) : (
              <ol>
                {issues.map((issue, index) => (
                  <li key={`${issue.code || 'issue'}-${index}`}>
                    <span className={severityClass(issue.severity)}>{issue.severity || 'notice'}</span>
                    <div><strong>{String(issue.code || 'recommendation').replaceAll('_', ' ')}</strong><p>{issue.message || ''}</p></div>
                  </li>
                ))}
              </ol>
            )}
          </section>
        </div>
      )}
    </div>
  );
}
