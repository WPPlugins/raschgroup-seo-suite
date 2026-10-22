const variableType = (variable) => typeof variable

const variableValue = (variable, defaultValue = null) => {
    if (variable === undefined || variable === null) {
        return defaultValue
    }
    if ((typeof variable === 'string' || Array.isArray(variable)) && variable.length === 0) {
        return defaultValue
    }
    return variable
}

const variableMapping = (variable, callback) => {
    if (Array.isArray(variable)) {
        variable.forEach((item, key) => callback(item, key))
        return
    }
    if (variable && typeof variable === 'object') {
        Object.keys(variable).forEach((key) => callback(key))
    }
}

export default function useVariable() {
    return { variableType, variableValue, variableMapping }
}
