import { useDispatch } from "react-redux"
import { initActions } from "../store/init-slice"
import Backdrop from "./Backdrop"
import FAQs from "./FAQs"
import SitemapActions from "./SitemapActions"


export default function PluginIndex(props) {
  const { faqs, settings } = props

  let dispatch = useDispatch()

  dispatch(initActions.setInit({
    keys: [
      {
        key: 'faqs',
        value: faqs.INDEX_FAQS
      },
      {
        key: 'filteredFAQs',
        value: faqs.INDEX_FAQS

      },
      {
        key: 'settings',
        value: settings
      }

    ]
  }))


  return <div className="rsosesu-page rsosesu-modern-page rsosesu-modern-page--overview" >
    <header className="rsosesu-modern-header">
      <div>
        <span className="rsosesu-modern-kicker">RSO Workspace</span>
        <h1>Search visibility at a glance</h1>
        <p>Manage your sitemap, find answers and open the tools required to improve your website.</p>
      </div>
      <span className="rsosesu-modern-header__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" focusable="false">
          <path d="M4 19V5" />
          <path d="M4 19h16" />
          <path d="m7 15 4-4 3 2 5-6" />
          <circle cx="7" cy="15" r="0.8" fill="currentColor" stroke="none" />
          <circle cx="11" cy="11" r="0.8" fill="currentColor" stroke="none" />
          <circle cx="14" cy="13" r="0.8" fill="currentColor" stroke="none" />
          <circle cx="19" cy="7" r="0.8" fill="currentColor" stroke="none" />
        </svg>
      </span>
    </header>
    <FAQs />
    <SitemapActions />
    <Backdrop />
  </div>
}
