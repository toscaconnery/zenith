export function convertTimbangToKg(amount, category) {
    let kgPerTimbang = 0;
    if (category === 'besar') {
        kgPerTimbang = 45;
    } else if (category === 'salai') {
        kgPerTimbang = 50;
    } else if (category === 'langsir') {
        kgPerTimbang = 50;
    }
    return amount * kgPerTimbang;
}