import { useCallback, useEffect, useState } from "react";

export default function useFetch() {



  const fetchData = useCallback(async (url, options, after) => {
    try {
      const response = await fetch(url, { ...options });
      if (!response.ok) {
        console.error(response)
        after({}, new Error(`Request failed with status ${response.status}`));
        return
      }

      after(await response.json(), null);
    } catch (error) {
      console.error(error)
      after({}, error);
    }
  }, []);



  return {
    fetchData,

  }

}
