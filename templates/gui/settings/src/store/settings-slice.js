import { createSlice } from "@reduxjs/toolkit";
import { act } from "react";

const settingsSlice = createSlice({
  name: "settings",
  initialState: {
    settings: null,
    capability:null
  },
  reducers: {
    setSettings(state, action) {
      state.settings = action.payload;
    },
    setCapability(state,action){
      state.capability=action.payload
    }
  },
});

export default settingsSlice;

export const settingsActions = settingsSlice.actions;
