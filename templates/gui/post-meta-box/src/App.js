import { Fragment, useEffect, useState } from "react";
import "./App.css";
import useFetch from "./hook/useFetch";

import Skeleton from 'react-loading-skeleton';
import PostMetaBox from "./component/PostMetaBox";

import { useDispatch } from "react-redux";
import useVariable from "./hook/useVariable";
import { metaDataActions } from "./store/metaData-slice";

function App() {
  const { fetchData } = useFetch();


  const [constants, setConstants] = useState(null)

  const [metaData, setMetaData] = useState(null)


  const [settings, setSettings] = useState(null)
  const [seoData, setSeoData] = useState(null)
  const [seoError, setSeoError] = useState(null)




  let constantsObject = ['COUNTRIES',
    'timezones',
    'SCHEMA_EVENT_PERFORMER_TYPE',
    'SCHEMA_EVENT_ATTENDANCE_MODE',
    'SCHEMA_EVENT_TICKET_AVAILABILITY',
    'SCHEMA_EVENT_STATUS', 'SCHEMA_EVENT_CURRENCY',
    'SCHEMA_ARTICLE_TYPES', 'SCHEMA_TYPES',
    'SCHEMA_AUTHOR_TYPES',
    'PRODUCT_IDENTIFICATION_PROPERTIES',
    'PRODUCT_OFFER_TYPES',
    'PRODUCT_AVAILABILITY',
    'PRODUCT_CONDITION',
    'PMB_GENERAL_NOTICE'
  ]


  let settingObject = ['enable_schema'];

  const rsoObject = window.rsosesu_object && typeof window.rsosesu_object === 'object' && !Array.isArray(window.rsosesu_object)
    ? window.rsosesu_object
    : {}

  let rsoRest = rsoObject.rest_api !== undefined
    ? rsoObject.rest_api
    : process.env.REACT_APP_RSOSESU_REST_BASE;

  let token = rsoObject.token !== undefined
    ? rsoObject.token
    : process.env.REACT_APP_TOKEN;

  let pageUrl = window.location.href

  let urlObject = new URL(pageUrl)

  const requestedPostId = urlObject.searchParams.get('post')
  const editorPostId = document.getElementById('post_ID')?.value
  const candidatePostId = requestedPostId || editorPostId
  const postId = candidatePostId && /^[1-9]\d*$/.test(candidatePostId)
    ? candidatePostId
    : null

  let dispatch = useDispatch()

  dispatch(metaDataActions.setPostId(postId))
  dispatch(metaDataActions.setRsoRest(rsoRest))
  dispatch(metaDataActions.setToken(token))

  const { variableValue } = useVariable()

  useEffect(() => {
    if (!postId) {
      return
    }

    fetchData(rsoRest + "constant?constant=" + constantsObject, { method: 'GET' , headers: {
      'X-WP-Nonce': token
    }  }, (response) => {
      setConstants(variableValue(response, []))
    })

    fetchData(rsoRest + 'metadata?post_id=' + postId, { method: 'GET' , headers: {
      'X-WP-Nonce': token
    }  }, (response) => {
      setMetaData(variableValue(response, []))
    })

    fetchData(rsoRest + 'setting?setting=' + settingObject, { method: 'GET' , headers: {
      'X-WP-Nonce': token
    }  }, (response) => {
      setSettings(variableValue(response, []))
    })

    fetchData(rsoRest + 'seo?post_id=' + postId, { method: 'GET' , headers: {
      'X-WP-Nonce': token
    }  }, (response, error) => {
      if (error) {
        setSeoError('Analysis data is unavailable. Check the RSO service connection in the plugin settings.')
        setSeoData({})
        return
      }
      setSeoError(null)
      setSeoData(variableValue(response, []))
    })

  }, []);



  return (
    <Fragment>
      {!postId
        ? <div className="notice notice-warning" role="alert">No valid post ID was provided. Save the post and reload the editor before using RSO analysis.</div>
        : (!constants || !metaData || !settings || !seoData
          ? <Skeleton count={10} />
          : <PostMetaBox constants={constants} metaData={metaData} settings={settings} seoData={seoData} seoError={seoError} />)}

    </Fragment>


  );
}

export default App;
