export const getCycleDuration = (cycle) => {
  let resObj = {
    months: 0,
    days: 0,
    totalDays: 0
  }

  if (cycle && cycle?.seed_date) {
    const startDate = new Date(cycle.seed_date);
    const endDate = new Date(cycle?.end_date ? cycle.end_date : new Date())

    if (endDate < startDate) {
      throw new Error('End date must be after start date');
    }

    let months = 0;
    let current = new Date(startDate);

    // Count complete months
    while (true) {
      const next = new Date(current);
      next.setMonth(next.getMonth() + 1);

      if (next > endDate) {
        break;
      }

      months++;
      current = next;
    }

    // Remaining days
    const days = Math.floor(
      (endDate - current) / (1000 * 60 * 60 * 24)
    );

    let totalDays = Math.floor(
      (endDate - startDate) / (1000 * 60 * 60 * 24)
    )
    resObj.months = months;
    resObj.days = days;
    resObj.totalDays = totalDays;

  } else {
    // cycle info not available
    return resObj;
  }
  return resObj;
}