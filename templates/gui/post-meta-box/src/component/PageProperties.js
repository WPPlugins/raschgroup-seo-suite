
import { faCircleInfo, faInfo } from "@fortawesome/free-solid-svg-icons";
import parse from 'html-react-parser';
import { Fragment, useEffect, useState } from "react";
import Skeleton from "react-loading-skeleton";
import { useDispatch, useSelector } from "react-redux";
import { loadingTimeActions } from "../store/loadingTime-slice";
import InfoIcon from "./InfoIcon";

export default function PageProperties  (props)  {

    const [loadingTimeObject, setLoadingTimeObject] = useState(null)
  
    let dispatch = useDispatch()
  
    let seoData = useSelector((state) => state.seoData.seoData) || {}
    useEffect(() => {
      if (!seoData.post_permalink) {
        const unavailable = {
          value: 'Unavailable',
          class: {
            class: 'tb-bg-warning',
            status: props.error || 'No page URL is available for the browser-side loading-time check.'
          }
        }
        setLoadingTimeObject(unavailable)
        dispatch(loadingTimeActions.setLoadingTime(unavailable))
        return
      }

      const start = Date.now();
      fetch(seoData.post_permalink, { method: "GET", mode: "no-cors" }).then(() => {
  
        let loadingTimeSeconds = ((Date.now() - start) / 1000).toFixed(2);
        let tdClass = null;
        let tdStatus = null
  
  
        if (loadingTimeSeconds < 1) {
          tdClass = 'tb-bg-primary'
          tdStatus = 'superb'
        } else if (loadingTimeSeconds >= 1 && loadingTimeSeconds < 2) {
          tdClass = 'tb-bg-success'
          tdStatus = 'good'
        } else if (loadingTimeSeconds >= 2 && loadingTimeSeconds < 3) {
          tdClass = 'tb-bg-warning'
          tdStatus = 'slow'
        } else if (loadingTimeSeconds >= 3) {
          tdClass = 'tb-bg-danger'
          tdStatus = 'too slow'
        }
  
        const measuredLoadingTime = {
          value: loadingTimeSeconds,
          class: {
            class: tdClass,
            status: tdStatus
          }
        }
        setLoadingTimeObject(measuredLoadingTime)
        dispatch(loadingTimeActions.setLoadingTime(measuredLoadingTime))

      }).catch(() => {
        const unavailable = {
          value: 'Unavailable',
          class: {
            class: 'tb-bg-warning',
            status: 'The browser-side loading-time check failed.'
          }
        }
        setLoadingTimeObject(unavailable)
        dispatch(loadingTimeActions.setLoadingTime(unavailable))
      })

    }, [dispatch, props.error, seoData.post_permalink])
  
  
    let postId = seoData.post_id
    const savedMeta = useSelector((state) => state.metaData.metaData) || {}
    const savedDescription = typeof savedMeta.description === 'string' ? savedMeta.description.trim() : ''
    const savedKeywords = typeof savedMeta.keywords === 'string' ? savedMeta.keywords.trim() : ''
    const postTitleValue = seoData.post_title && typeof seoData.post_title === 'object' ? seoData.post_title : {}
    const postTitleClass = postTitleValue.class && typeof postTitleValue.class === 'object' ? postTitleValue.class : {}
    let postTitle = {
      value: postTitleValue.value ?? '',
      class: {
        class: postTitleClass.class ?? '',
        status: postTitleClass.status ?? ''
      }
    }
    const hasDescriptionValue = seoData.has_description && typeof seoData.has_description === 'object' ? seoData.has_description : {}
    let hasDescription = savedDescription
      ? { value: true, class: 'tb-bg-success' }
      : { value: Boolean(hasDescriptionValue.value), class: hasDescriptionValue.class ?? 'tb-bg-warning' }
    let descriptions = savedDescription
      ? [{ value: savedDescription, class: 'tb-bg-success', status: 'Saved RSO metadata' }]
      : (Array.isArray(seoData.descriptions) ? seoData.descriptions : [])
    const hasKeywordsValue = seoData.has_keywords && typeof seoData.has_keywords === 'object' ? seoData.has_keywords : {}
    let hasKeywords = savedKeywords
      ? { value: true, class: 'tb-bg-success' }
      : { value: Boolean(hasKeywordsValue.value), class: hasKeywordsValue.class ?? 'tb-bg-warning' }
    let keywords = savedKeywords
      ? [{ value: savedKeywords, class: 'tb-bg-success', status: 'Saved RSO metadata' }]
      : (Array.isArray(seoData.keywords) ? seoData.keywords : [])
    let keywordsUsageInContent = seoData.keywords_usage_in_content && typeof seoData.keywords_usage_in_content === 'object'
      ? seoData.keywords_usage_in_content
      : { value: [], class: 'tb-bg-warning' }
    if (!Array.isArray(keywordsUsageInContent.value)) {
      keywordsUsageInContent = { ...keywordsUsageInContent, value: [] }
    }
    let keywordHasUsage = keywordsUsageInContent.value.length !== 0
    let ContentLength = seoData.content_length
    const contentWordsCountValue = seoData.content_words_count && typeof seoData.content_words_count === 'object' ? seoData.content_words_count : {}
    const contentWordsCountClass = contentWordsCountValue.class && typeof contentWordsCountValue.class === 'object' ? contentWordsCountValue.class : {}
    let ContentWordsCount = {
      value: contentWordsCountValue.value ?? 0,
      class: {
        class: contentWordsCountClass.class ?? '',
        status: contentWordsCountClass.status ?? ''
      }
    }
    let CURLINFO_STARTTRANSFER_TIME = seoData.CURLINFO_STARTTRANSFER_TIME
    let CURLINFO_REDIRECT_COUNT = seoData.CURLINFO_REDIRECT_COUNT
    let permalink = seoData.post_permalink
    let moreInfo = seoData.more_info_url
  
  
  
    return <div className="tab-pane fade show active" id="nav-page_attr" role="tabpanel" aria-labelledby="nav-page_attr-tab">
      {props.error && <div className="notice notice-warning" role="alert"><p>{props.error}</p></div>}
  
      <div className="card shadow  bg-white rounded">
        <div className="card-body p-0 rounded" style={{ overflow: 'auto' }}>
  
  
          <table className="table post-details-table mb-0">
            <thead>
              <tr>
                <th scope="col" className="bg-secondary text-white">Attribute</th>
                <th scope="col" className="bg-secondary text-white">Value</th>
              </tr>
            </thead>
            <tbody>
  
              <tr>
                <td>PostId</td>
                <td>{postId}</td>
              </tr>
              <tr>
                <td>PostTitle</td>
                <td className={postTitle.class.class}>{postTitle.value} 
                <InfoIcon title={postTitle.class.status} icon={faCircleInfo} withBubble={true} /></td>
              </tr>
  
              <tr>
                <td>HasDescription</td>
                <td className={hasDescription.class}>{hasDescription.value ? 'True' : 'False'}</td>
              </tr>
  
  
              <tr>
                <td>Description</td>
                <td>
                  
                    <table className="table post-details-table shadow p-3 bg-white rounded">
                      <tr>
                        <th className="bg-secondary text-white">Content</th>
                        <th className="bg-secondary text-white">Status</th>
                      </tr>
  
                      {descriptions.map((description, index) => {
                        const desc = description && typeof description === 'object' ? description : {}
  
                        return <tr key={index} >
                          <td>
                            {parse(String(desc.value ?? ''))}
                          </td>
                          <td className={desc.class}>
                            {parse(String(desc.status ?? ''))}
                          </td>
                        </tr>
  
  
                      })}
  
  
                    </table>
                  
  
  
                </td>
              </tr>
  
              <tr>
                <td>HasKeywords</td>
                <td className={hasKeywords.class}>{hasKeywords.value ? 'True' : 'False'}</td>
              </tr>
  
              <tr>
                <td>Keywords</td>
  
                <td>
                  
                    <table className="table post-details-table shadow p-3 bg-white rounded">
                      <tr>
                        <th className="bg-secondary text-white">Content</th>
                        <th className="bg-secondary text-white">Status</th>
                      </tr>
  
                      {keywords.map((keywordValue, index) => {
                        const keyword = keywordValue && typeof keywordValue === 'object' ? keywordValue : {}
                       
  
                        return <tr key={index} >
                          <td>
                            {parse(String(keyword.value ?? ''))}
                          </td>
                          <td className={keyword.class}>
                            {parse(String(keyword.status ?? ''))}
                          </td>
                        </tr>
  
  
                      })}
  
  
                    </table>
                  
  
  
                </td>
              </tr>
  
              <tr>
                <td>KeywordsUsageInContent</td>
                <td className={keywordsUsageInContent.class}>
                  {keywordHasUsage &&
  
                    <table className="table post-details-table shadow p-3  bg-white rounded">
                      <thead>
                        <tr>
                          <th className="bg-secondary text-white">
                            keyword
                          </th>
                          <th className="bg-secondary text-white">
                            usage
                          </th>
                          <th className="bg-secondary text-white">
                            Frequent
                          </th>
                        </tr>
                      </thead>
                      <tbody>
                        {keywordsUsageInContent.value.map((usageValue, index) => {
                          const usage = usageValue && typeof usageValue === 'object' ? usageValue : {}
                          const frequent = usage.frequent && typeof usage.frequent === 'object' ? usage.frequent : {}
  
                          return <tr key={index} >
                            <td>{usage.keyword}</td>
                            <td className={usage.is_used ? 'tb-bg-success' : 'tb-bg-danger'} >{usage.is_used ? 'True' : 'False'}</td>
                            <td className={frequent.class ?? ''}>{frequent.value ?? 0} <InfoIcon icon={faInfo}  />  {frequent.status ?? ''}</td>
                          </tr>
  
                        })}
  
  
                      </tbody>
                    </table>
  
                  }
  
  
                </td>
              </tr>
  
  
              <tr>
                <td>ContentLength</td>
                <td>{ContentLength}</td>
              </tr>
              <tr>
                <td>ContentWordsCount</td>
                <td className={ContentWordsCount.class.class}>{ContentWordsCount.value} <InfoIcon withBubble={true} icon={faCircleInfo} title={ContentWordsCount.class.status} />
               
                </td>
              </tr>
  
  
              <tr>
                <td>LoadingTime</td>
                <td className={!loadingTimeObject ? "post_loading_time" : "post_loading_time " + loadingTimeObject.class.class}>
                  {!loadingTimeObject ? <Skeleton count={2} /> :
                    <Fragment>
                      <span>{loadingTimeObject.value} </span>
                      <InfoIcon icon={faCircleInfo} title={loadingTimeObject.class.status} withBubble={true} />
                     
                    </Fragment>}
  
                </td>
              </tr>
  
              <tr>
                <td>FirstByteTime</td>
                <td>{CURLINFO_STARTTRANSFER_TIME}</td>
              </tr>
  
              <tr>
                <td>RedirectCount</td>
                <td>{CURLINFO_REDIRECT_COUNT}</td>
              </tr>
  
              <tr>
                <td>Permalink</td>
                <td><a href={permalink} target="_blank" rel="noreferrer" className="index-links">{permalink}</a></td>
              </tr>
  
              <tr>
                <td>MoreInfo</td>
                <td><a href={moreInfo} target="_blank" rel="noreferrer" className="index-links">{postTitle.value}</a></td>
              </tr>
  
            </tbody>
          </table>
  
  
        </div>
  
  
      </div>
  
  
    </div>
  };
