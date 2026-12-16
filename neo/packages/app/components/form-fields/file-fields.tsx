import { View, Row } from 'app/design/view'
import { Text } from 'app/design/typography'
import { Input, NeoButton } from 'app/design/controls'
import { Icon } from 'app/ui/atoms/icon'
import Dropdown from 'app/ui/atoms/dropdown'
import Checkbox from 'app/ui/atoms/checkbox'
import UploadProgress from 'app/ui/atoms/upload-progress'
import { appSetting } from 'app/lib/util'
import {
    fileFieldOptions,
    fileFieldValue,
    isFileFieldVisible,
    type FieldFile,
    type FileField,
} from 'app/lib/form/file-fields'
import { useTranslation } from 'react-i18next'

type Props = {
    files: FieldFile[];
    fields: FileField[];
    onChange: (file: FieldFile, field: FileField, value: string) => void;
    onRemove: (file: FieldFile) => void;
}

/** Files that have fields of their own (`file_fields`, Market): a card per file instead of a tile. */
export default function FileFieldsList({ files, fields, onChange, onRemove }: Props) {
    const { t } = useTranslation()
    const captionClasses = appSetting('forms', 'caption_classes')

    return (
        <View className="w-full gap-3 mt-2">
            {files.map((file, index) => {
                const fileName = String(file.file_name || file.fileName || '')
                return (
                    <View
                        key={String(file.hash ?? file.file_id ?? index)}
                        className="w-full gap-4 rounded-xl border border-border p-4"
                    >
                        <Row className="items-center gap-3">
                            <View className="h-10 w-10 items-center justify-center rounded-lg bg-muted">
                                {file.preload
                                    ? <UploadProgress uploadId={file.uploadId} size={24} />
                                    : <Icon icon="File" size={20} className="text-muted-foreground" />}
                            </View>
                            <Text className="flex-1 min-w-0 text-sm font-medium text-foreground" numberOfLines={1}>
                                {fileName}
                            </Text>
                            <NeoButton
                                style="borderless"
                                controlSize="small"
                                borderShape="circle"
                                image="X"
                                accessibilityLabel={`${t('Remove')} ${fileName}`}
                                onPress={() => onRemove(file)}
                            />
                        </Row>

                        {fields.filter((field) => isFileFieldVisible(fields, file, field)).map((field) => {
                            const value = fileFieldValue(fields, file, field.name)

                            if (field.type === 'main')
                                return (
                                    <Checkbox
                                        key={field.name}
                                        title={field.caption}
                                        status={value ? 'checked' : 'unchecked'}
                                        onPress={() => onChange(file, field, value ? '' : '1')}
                                    />
                                )

                            return (
                                <View key={field.name} className="w-full gap-2">
                                    <Text className={captionClasses}>{field.caption}</Text>
                                    {field.type === 'select' ? (
                                        <Dropdown
                                            caption={field.caption}
                                            accessibilityLabel={field.caption}
                                            labelField="label"
                                            valueField="value"
                                            data={fileFieldOptions(fields, files, file, field)}
                                            value={value}
                                            onChange={(next) => onChange(file, field, String(next))}
                                        />
                                    ) : (
                                        <Input
                                            value={value}
                                            onChangeText={(next: string) => onChange(file, field, next)}
                                            autoCorrect={false}
                                            autoCapitalize="none"
                                            aria-label={field.caption}
                                        />
                                    )}
                                </View>
                            )
                        })}
                    </View>
                )
            })}
        </View>
    )
}
