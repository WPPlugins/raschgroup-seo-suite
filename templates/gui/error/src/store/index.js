import { configureStore } from "@reduxjs/toolkit";

import backdropSlice from "./backdrop-slice";

const store = configureStore({
  reducer: {

    backdrop:backdropSlice.reducer
  },
});

export default store;
