import { useCallback, useEffect, useState } from "react";

export default function useFetch() {



  const fetchData = useCallback(async (url, options, after) => {
   
    let response = await fetch(
      url,
      { ...options }
    );

    if (response.ok) {
      response.json().then((data) => {

        after(data);

      })
    } else {
      console.error(response)
    }



  }, []);



  return {
    fetchData,

  }

}
