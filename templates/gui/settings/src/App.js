import { Fragment, useEffect, useReducer } from "react";
import "./App.css";
import useFetch from "./hook/useFetch";

import { useDispatch } from "react-redux";
import useVariable from "./hook/useVariable";
import { metaDataActions } from "./store/metaData-slice";

import Skeleton from 'react-loading-skeleton';
import Settings from "./component/Settings";

function App() {
  const { fetchData } = useFetch();


  const appReducer = (state, action) => {
    switch (action.type) {
      case 'CONSTANTS':
        return { ...state, constants: action.data }
      case 'OPTION':
        return { ...state, option: action.data }
      case 'SETTINGS':
        return { ...state, settings: action.data }
      case 'CAPABILITY':
        return { ...state, capability: action.data }

    }
  }

  const [reducerState, reducerDispatch] = useReducer(appReducer, {
    constants: null,
    settings: null,
    option: null,
    capability: null

  })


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
    'PMB_GENERAL_NOTICE',
    'post_types',
    'categories',
    'PRIORITIES',
    'CHANGE_FREQUENCIES',
    'CRONJOBS',
    'CRONJOB_FREQUENCIES',
    'TO_CACHE',
    'time_constants'

  ]

  let settingObject = ['XSLTProcessor', 'blog_public', 'url_blog_public', 'robots_text_url'];




  const rsoObject =
    window.rsosesu_object !== null &&
      typeof window.rsosesu_object === 'object' &&
      !Array.isArray(window.rsosesu_object)
      ? window.rsosesu_object
      : {};

  let rsoRest =
    rsoObject.rest_api !== undefined
      ? rsoObject.rest_api
      : process.env.REACT_APP_RSOSESU_REST_BASE;

  let token = rsoObject.token !== undefined
    ? rsoObject.token
    : process.env.REACT_APP_TOKEN;



  let dispatch = useDispatch()


  dispatch(metaDataActions.setRsoRest(rsoRest))

  dispatch(metaDataActions.setToken(token))

  const { variableValue } = useVariable()

  useEffect(() => {

    fetchData(rsoRest + "constant?constant=" + constantsObject, {
      method: 'GET', headers: {
        'X-WP-Nonce': token
      }
    }, (response) => {
      reducerDispatch(
        {
          type: 'CONSTANTS',
          data: variableValue(response, [])
        }
      )

    })


    fetchData(rsoRest + 'option?option=' + ['rsosesu_options'], {
      method: 'GET', headers: {
        'X-WP-Nonce': token
      }
    }, (response) => {
      reducerDispatch(
        {
          type: 'OPTION',
          data: variableValue(response, [])
        }
      )
    })

    fetchData(rsoRest + 'setting?setting=' + settingObject, {
      method: 'GET', headers: {
        'X-WP-Nonce': token
      }
    }, (response) => {
      reducerDispatch(
        {
          type: 'SETTINGS',
          data: variableValue(response, [])
        }
      )
    })

    fetchData(rsoRest + 'capability?capability=' + ['manage_options'], {
      method: 'GET', headers: {
        'X-WP-Nonce': token
      }
    }, (response) => {

      reducerDispatch(
        {
          type: 'CAPABILITY',
          data: variableValue(response, [])
        }
      )
    })

  }, []);



  return (
    <Fragment>
      {!reducerState.constants || !reducerState.option || !reducerState.settings || !reducerState.capability ? <Skeleton count={50} /> :
        <Settings

          constants={reducerState.constants}
          option={reducerState.option}
          settings={reducerState.settings}
          capability={reducerState.capability}

        />}

    </Fragment>


  );
}

export default App;
