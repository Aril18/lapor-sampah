export const pickupLabels = { submitted: 'Menunggu peninjauan', quoted: 'Menunggu persetujuan biaya', accepted: 'Menunggu pembayaran', cancelled: 'Dibatalkan', scheduled: 'Terjadwal', collecting: 'Dalam penjemputan', completed: 'Penjemputan selesai' };
export const wasteLabels = { organic: 'Organik', recyclable: 'Daur ulang', mixed: 'Campuran', bulky: 'Sampah berukuran besar' };

export const pickupStatusLabel = pickup => pickup.status === 'accepted' && pickup.invoiceStatus === 'paid'
    ? 'Menunggu penjadwalan' : pickupLabels[pickup.status];
