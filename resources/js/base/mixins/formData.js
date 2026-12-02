// FormData has no null: an empty string reaches Laravel as null through ConvertEmptyStringsToNull
export const formValue = (value) => {
    if (value === null || value === undefined) {
        return '';
    }

    if (typeof value === 'boolean') {
        return value ? '1' : '0';
    }

    return value;
};

// Upload fields hold either a new file ({file}), a File, or the URL of the stored one
export const fileOrUrl = (entry, urlKey = 'image') => {
    if (entry && entry.file) {
        return entry.file;
    }

    if (entry && typeof entry === 'object' && !(entry instanceof Blob)) {
        return entry[urlKey];
    }

    return entry;
};

export const appendValue = (formData, key, value) => formData.append(key, formValue(value));
