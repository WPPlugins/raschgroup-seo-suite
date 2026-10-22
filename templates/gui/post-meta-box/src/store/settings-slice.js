import { createSlice } from "@reduxjs/toolkit";

const settingsSlice = createSlice({
  name: "settings",
  initialState: {
    settings: null,
  },
  reducers: {
    setSettings(state, action) {
      state.settings = action.payload;
    },
  },
});

export default settingsSlice;

export const settingsActions = settingsSlice.actions;
