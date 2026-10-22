import { configureStore } from "@reduxjs/toolkit";

import backdropSlice from "./backdrop-slice";

import initSlice from "./init-slice";
import filterSlice from "./filter-slice";

const store = configureStore({
  reducer: {

    backdrop: backdropSlice.reducer,
    init: initSlice.reducer,
    filter: filterSlice.reducer
  },
});

export default store;
