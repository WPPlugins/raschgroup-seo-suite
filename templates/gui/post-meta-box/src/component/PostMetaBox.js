import { useEffect } from "react";
import { useDispatch } from "react-redux";
import { constantsActions } from "../store/constants-slice";
import { metaDataActions } from "../store/metaData-slice";
import { seoDataActions } from "../store/seoData-slice";
import { settingsActions } from "../store/settings-slice";
import PageProperties from "./PageProperties";
import SchemaEvent from "./SchemaEvent";
import SchemaFAQ from "./SchemaFAQ";
import SchemaHowTo from "./SchemaHowTo";
import SchemaPerson from "./SchemaPerson";
import SchemaProduct from "./SchemaProduct";

import Indexing from "./Indexing";
import SchemaArticle from "./SchemaArticle";
import SchemaBreadCrumb from "./SchemaBreadCrumb";
import SchemaGenerally from "./SchemaGenerally";
import SchemaWebsite from "./SchemaWebsite";
import Seo from "./Seo";
import Sitemap from "./Sitemap";


export default function PostMetaBox(props) {
  const { constants, metaData, settings, seoData, seoError } = props;


  let dispatch = useDispatch()

  dispatch(constantsActions.setConstants(constants))
  dispatch(settingsActions.setSettings(settings))
  dispatch(seoDataActions.setSeoData(seoData))
  dispatch(metaDataActions.setMetaData(metaData))

  useEffect(() => {
    if (new URLSearchParams(window.location.search).get('section') === 'seo') {
      document.getElementById('nav-seo-tab')?.click();
    }
  }, []);


  return (
    <Wrapper>
      <PageProperties error={seoError} />
      <Sitemap/>
      <Indexing/>
      <Seo/>
      <SchemaGenerally/>
      <SchemaArticle/>
      <SchemaBreadCrumb/>
      <SchemaPerson />
      <SchemaEvent />
      <SchemaFAQ />
      <SchemaHowTo />
      <SchemaProduct />
      <SchemaWebsite />
    </Wrapper>
  );

}


const Wrapper = ({ children }) => {


  return <div className="rsosesu-pages rsosesu-modern-page rsosesu-modern-page--postmeta">
    <header className="rsosesu-modern-header rsosesu-modern-header--compact">
      <div>
        <span className="rsosesu-modern-kicker">Page optimisation</span>
        <h2>RSO page settings</h2>
        <p>Control search appearance, indexing and structured data for this content.</p>
      </div>
      <span className="rsosesu-modern-header__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" focusable="false">
          <circle cx="10.8" cy="10.8" r="6.3" />
          <path d="m15.4 15.4 4.2 4.2" />
        </svg>
      </span>
    </header>
    <nav>
      <div className="nav nav-tabs" id="nav-tab" role="tablist">

        <button className="nav-link active" id="nav-page_attr-tab" data-bs-toggle="tab" data-bs-target="#nav-page_attr" type="button" role="tab" aria-controls="nav-page_attr" aria-selected="true">Page Properties</button>
        <button className="nav-link " id="nav-sitemap-tab" data-bs-toggle="tab" data-bs-target="#nav-sitemap" type="button" role="tab" aria-controls="nav-sitemap" aria-selected="true">Sitemap</button>

        <button className="nav-link" id="nav-indexing-tab" data-bs-toggle="tab" data-bs-target="#nav-indexing" type="button" role="tab" aria-controls="nav-indexing" aria-selected="false">Indexing</button>

        <button className="nav-link" id="nav-seo-tab" data-bs-toggle="tab" data-bs-target="#nav-seo" type="button" role="tab" aria-controls="nav-seo" aria-selected="false">Seo</button>

        <button className="nav-link" id="nav-schema-tab" data-bs-toggle="tab" data-bs-target="#nav-schema" type="button" role="tab" aria-controls="nav-schema" aria-selected="false">Schema Generally</button>
        <button className="nav-link" id="nav-schema-article-tab" data-bs-toggle="tab" data-bs-target="#nav-schema-article" type="button" role="tab" aria-controls="nav-schema-article" aria-selected="false">Schema Article</button>
        <button className="nav-link" id="nav-schema-breadcrumb-tab" data-bs-toggle="tab" data-bs-target="#nav-schema-breadcrumb" type="button" role="tab" aria-controls="nav-schema-breadcrumb" aria-selected="false">Schema Breadcrumb</button>

        <button className="nav-link" id="nav-schema-person-tab" data-bs-toggle="tab" data-bs-target="#nav-schema-person" type="button" role="tab" aria-controls="nav-schema-person" aria-selected="false">Schema Person</button>
        <button className="nav-link" id="nav-schema-event-tab" data-bs-toggle="tab" data-bs-target="#nav-schema-event" type="button" role="tab" aria-controls="nav-schema-event" aria-selected="false">Schema Event</button>
        <button className="nav-link" id="nav-schema-faq-tab" data-bs-toggle="tab" data-bs-target="#nav-schema-faq" type="button" role="tab" aria-controls="nav-schema-faq" aria-selected="false">Schema FAQ</button>
        <button className="nav-link" id="nav-schema-howto-tab" data-bs-toggle="tab" data-bs-target="#nav-schema-howto" type="button" role="tab" aria-controls="nav-schema-howto" aria-selected="false">Schema How-to</button>
        <button className="nav-link" id="nav-schema-product-tab" data-bs-toggle="tab" data-bs-target="#nav-schema-product" type="button" role="tab" aria-controls="nav-schema-product" aria-selected="false">Schema Product</button>
       
        <button className="nav-link" id="nav-schema-website-tab" data-bs-toggle="tab" data-bs-target="#nav-schema-website" type="button" role="tab" aria-controls="nav-schema-website" aria-selected="false">Schema Website</button>


      </div>
    </nav>


    <div className="tab-content rsosesu_panel" id="nav-tabContent">
      {children}
    </div>

  </div>
}
