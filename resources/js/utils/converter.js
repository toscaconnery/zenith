export function convertTimbangToKg(amount, category, harvest) {
    let kgPerTimbang = 0;
    if (harvest?.adult_scale || harvest?.smoked_scale || harvest?.transfer_scale) {
        if (category === 'besar') {
            kgPerTimbang = harvest.adult_scale;
        } else if (category === 'salai') {
            kgPerTimbang = harvest.smoked_scale;
        } else if (category === 'langsir') {
            kgPerTimbang = harvest.transfer_scale;
        }
        return amount * kgPerTimbang;
    }
    return 0;
}