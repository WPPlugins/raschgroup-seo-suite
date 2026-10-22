import { configureStore } from "@reduxjs/toolkit";
import metaDataSlice from "./metaData-slice";
import schemaDataSlice from "./schemaData-slice";
import constantsSlice from "./constants-slice";
import seoDataSlice from "./seoData-slice";
import settingsSlice from "./settings-slice";
import loadingTimeSlice from "./loadingTime-slice";

const store = configureStore({
  reducer: {
    metaData: metaDataSlice.reducer,
    schemaData:schemaDataSlice.reducer,
    constants:constantsSlice.reducer,
    seoData:seoDataSlice.reducer,
    settings:settingsSlice.reducer,
    loadingTime:loadingTimeSlice.reducer
  },
});

export default store;
