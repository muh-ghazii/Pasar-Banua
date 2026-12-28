import FormField from '@/components/shared/form-field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export type BankAccountData = {
    bank_name: string;
    bank_account_number: string;
    bank_account_holder: string;
};

/** Isian rekening pencairan UMKM, dipakai di pendaftaran dan profil. */
export default function BankAccountFields({
    banks,
    data,
    errors,
    onChange,
}: {
    banks: string[];
    data: BankAccountData;
    errors: Partial<Record<keyof BankAccountData, string>>;
    onChange: (key: keyof BankAccountData, value: string) => void;
}) {
    return (
        <>
            <div className="grid gap-5 sm:grid-cols-2">
                <FormField
                    label="Bank"
                    htmlFor="bank_name"
                    error={errors.bank_name}
                    required
                >
                    <Select
                        name="bank_name"
                        value={data.bank_name}
                        onValueChange={(v) => onChange('bank_name', v)}
                    >
                        <SelectTrigger
                            id="bank_name"
                            className="w-full"
                            aria-invalid={!!errors.bank_name}
                        >
                            <SelectValue placeholder="Pilih bank" />
                        </SelectTrigger>
                        <SelectContent>
                            {banks.map((bank) => (
                                <SelectItem key={bank} value={bank}>
                                    {bank}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </FormField>
                <FormField
                    label="Nomor rekening"
                    htmlFor="bank_account_number"
                    error={errors.bank_account_number}
                    required
                >
                    <Input
                        id="bank_account_number"
                        name="bank_account_number"
                        inputMode="numeric"
                        autoComplete="off"
                        maxLength={30}
                        required
                        value={data.bank_account_number}
                        onChange={(e) =>
                            onChange('bank_account_number', e.target.value)
                        }
                        placeholder="Angka saja"
                        aria-invalid={!!errors.bank_account_number}
                    />
                </FormField>
            </div>
            <FormField
                label="Nama pemilik rekening"
                htmlFor="bank_account_holder"
                error={errors.bank_account_holder}
                hint="Tulis persis seperti di buku tabungan."
                required
            >
                <Input
                    id="bank_account_holder"
                    name="bank_account_holder"
                    autoComplete="off"
                    maxLength={120}
                    required
                    value={data.bank_account_holder}
                    onChange={(e) =>
                        onChange('bank_account_holder', e.target.value)
                    }
                    aria-invalid={!!errors.bank_account_holder}
                />
            </FormField>
        </>
    );
}
