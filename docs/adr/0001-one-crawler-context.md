# One Crawler context with browse and scrape façades

The consuming apps already split “Crawler” from “Scrapper”, but logistic’s Scrapper is a Ceneo site driver, which this product does not own. What remains is act vs read on the same Session. Two bounded contexts that must share cookies, transports, and Chrome profiles would be a leaky boundary. The package is one Crawler context: Session is the aggregate; browse and scrape are façades over it, not a second business.
