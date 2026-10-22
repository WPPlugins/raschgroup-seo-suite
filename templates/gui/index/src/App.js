
import { Fragment, useEffect, useReducer } from 'react';
import Skleton from 'react-loading-skeleton';
import { useDispatch } from 'react-redux';
import './App.css';
import PluginIndex from './component/PluginIndex';
import useFetch from './hook/useFetch';
import useVariable from './hook/useVariable';
import { initActions } from './store/init-slice';

const CONSTANTS = ['INDEX_FAQS'];
const SETTINGS = ['sitemap_index'];

function App() {

  const { fetchData } = useFetch()
  const { variableValue } = useVariable()



  const runtimeConfig = window.rsosesu_object && typeof window.rsosesu_object === 'object' && !Array.isArray(window.rsosesu_object)
    ? window.rsosesu_object
    : {}
  const rsoRest = typeof runtimeConfig.rest_api === 'string' && runtimeConfig.rest_api.length > 0
      ? runtimeConfig.rest_api
      : process.env.REACT_APP_RSOSESU_REST_BASE;

  const token = typeof runtimeConfig.token === 'string' && runtimeConfig.token.length > 0
    ? runtimeConfig.token
    : process.env.REACT_APP_TOKEN;


  const dispatch = useDispatch()
  useEffect(() => {
    dispatch(initActions.setInit({
      keys: [
        {
          key: 'token',
          value: token
        }
        , {
          key: 'rsoRest',
          value: rsoRest
        }
      ]
    }))
  }, [dispatch, rsoRest, token])

  const initReducer = (state, action) => {
    switch (action.type) {
      case 'FAQS':
        return { ...state, faqs: action.data }
      case 'SETTINGS':
        return { ...state, settings: action.data }
      default:
        return state
    }
  }

  const [initState, initDispatch] = useReducer(initReducer, {
    faqs: null,
    settings: null
  })


  useEffect(() => {

    fetchData(rsoRest + "constant?constant=" + CONSTANTS, { method: 'GET', headers: {
      'X-WP-Nonce': token
    } }, (response) => {
      initDispatch(
        {
          type: 'FAQS',
          data: variableValue(response, [])
        }
      )

    })
    fetchData(rsoRest + "setting?setting=" + SETTINGS, { method: 'GET', headers: {
      'X-WP-Nonce': token
    } }, (response) => {
      initDispatch(
        {
          type: 'SETTINGS',
          data: variableValue(response, [])
        }
      )

    })


  }, [fetchData, rsoRest, token, variableValue])


  return (
    <Fragment>
      {!initState.faqs || !initState.settings ? <Skleton count={50} /> : <PluginIndex faqs={initState.faqs} settings={initState.settings} />}
    </Fragment>
  );
}

export default App;
