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
      <span className="rsosesu-modern-header__icon fa fa-line-chart" aria-hidden="true"></span>
    </header>
    <FAQs />
    <SitemapActions />
    <Backdrop />
  </div>
}
