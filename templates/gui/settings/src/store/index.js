import { configureStore } from "@reduxjs/toolkit";
import metaDataSlice from "./metaData-slice";
import schemaDataSlice from "./schemaData-slice";
import constantsSlice from "./constants-slice";
import seoDataSlice from "./seoData-slice";
import settingsSlice from "./settings-slice";
import loadingTimeSlice from "./loadingTime-slice";
import optionSlice from "./option-slice";
import formSlice from "./form-slice";
import backdropSlice from "./backdrop-slice";

const store = configureStore({
  reducer: {
    metaData: metaDataSlice.reducer,
    schemaData:schemaDataSlice.reducer,
    constants:constantsSlice.reducer,
    seoData:seoDataSlice.reducer,
    settings:settingsSlice.reducer,
    loadingTime:loadingTimeSlice.reducer,
    option:optionSlice.reducer,
    form:formSlice.reducer,
    backdrop:backdropSlice.reducer
  },
});

export default store;
