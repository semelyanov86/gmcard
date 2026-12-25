export interface StoredPromoPhoto {
    /** 0 stands for a cover that has no record in the gallery yet. */
    id: number;
    path: string;
}

/** A file chosen in the form and not uploaded yet. */
export interface NewPromoPhoto {
    file: File;
}

export type PromoPhoto = StoredPromoPhoto | NewPromoPhoto;
