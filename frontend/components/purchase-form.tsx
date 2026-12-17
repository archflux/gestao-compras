"use client";

import { useEffect, useState, useTransition } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Alert, Button, Card, Form, Input, InputNumber, Statistic } from "antd";
import { DeleteOutlined, PlusOutlined } from "@ant-design/icons";
import type { CreateResult } from "@/app/purchases/new/actions";
import { guardarFiltroInicial } from "@/lib/filtro-inicial";
import { formatBRL } from "@/lib/format";
import { purchaseAmount, type PurchaseFormValues } from "@/lib/purchase-form";

const required = { required: true, message: "Campo obrigatório" };
const money = { min: 0, precision: 2, decimalSeparator: ",", prefix: "R$", className: "campo-numero" } as const;

export function PurchaseForm({ save }: { save: (values: PurchaseFormValues) => Promise<CreateResult> }) {
  const [form] = Form.useForm<PurchaseFormValues>();
  const [pending, startTransition] = useTransition();
  const [result, setResult] = useState<(CreateResult & { code: string }) | null>(null);
  const router = useRouter();

  // A listagem abre já filtrada pelo código, sem parâmetro na URL: o filtro vai pelo sessionStorage.
  function verNaListagem(code: string) {
    guardarFiltroInicial({ reference_code: code });
    router.push("/purchases");
  }

  const products = Form.useWatch("products", form);
  const discount = Form.useWatch("discount", form);
  const amount = purchaseAmount(products, discount);

  // Só depois de o aviso aparecer na tela: rolar antes disso é desfeito pelo navegador.
  useEffect(() => {
    if (result) window.scrollTo({ top: 0 });
  }, [result]);

  function submit(values: PurchaseFormValues) {
    startTransition(async () => {
      const response = await save(values);
      setResult({ ...response, code: values.reference_code.trim() });
      if ("status" in response && response.status === "created") form.resetFields();
    });
  }

  return (
    <Form
      form={form}
      layout="vertical"
      onFinish={submit}
      initialValues={{ discount: 0, products: [{ quantity: 1 }] }}
      className="formulario"
      scrollToFirstError
    >
      {result && (
        <Alert
          showIcon
          type={"error" in result ? "error" : result.status === "created" ? "success" : "warning"}
          message={
            "error" in result
              ? result.error
              : result.status === "created"
                ? `Compra ${result.code} registrada.`
                : `O código ${result.code} já existia. Nada foi alterado.`
          }
          action={
            "status" in result && (
              <Button type="link" onClick={() => verNaListagem(result.code)}>
                Ver na listagem
              </Button>
            )
          }
        />
      )}

      <Card title="Compra" className="cartao">
        <div className="grade-campos grade-campos-formulario">
          <Form.Item name="reference_code" label="Código de referência" rules={[required]}>
            <Input maxLength={255} />
          </Form.Item>
          <Form.Item name="purchased_at" label="Data e hora (Brasília)" rules={[required]}>
            <Input type="datetime-local" />
          </Form.Item>
          <Form.Item name="discount" label="Desconto">
            <InputNumber {...money} />
          </Form.Item>
        </div>
        <Form.Item name="notes" label="Observações">
          <Input.TextArea rows={2} maxLength={1000} />
        </Form.Item>
      </Card>

      <Card title="Cliente" className="cartao">
        <div className="grade-campos grade-campos-formulario">
          <Form.Item name={["customer", "name"]} label="Nome" rules={[required]}>
            <Input maxLength={255} />
          </Form.Item>
          <Form.Item
            name={["customer", "email"]}
            label="E-mail"
            rules={[required, { type: "email", message: "E-mail inválido" }]}
          >
            <Input type="email" maxLength={255} />
          </Form.Item>
          <Form.Item name={["customer", "cpf"]} label="CPF" rules={[required]}>
            <Input inputMode="numeric" maxLength={14} placeholder="000.000.000-00" />
          </Form.Item>
        </div>
      </Card>

      <Card title="Produtos" className="cartao">
        <Form.List name="products">
          {(fields, { add, remove }) => (
            <>
              {fields.map((field) => (
                <div key={field.key} className="linha-produto">
                  <Form.Item name={[field.name, "name"]} label="Produto" rules={[required]}>
                    <Input maxLength={255} />
                  </Form.Item>
                  <Form.Item name={[field.name, "quantity"]} label="Quantidade" rules={[required]}>
                    <InputNumber min={1} precision={0} className="campo-numero" />
                  </Form.Item>
                  <Form.Item name={[field.name, "unit_price"]} label="Valor unitário" rules={[required]}>
                    <InputNumber {...money} />
                  </Form.Item>
                  <Button
                    icon={<DeleteOutlined />}
                    aria-label="Remover produto"
                    disabled={fields.length === 1}
                    onClick={() => remove(field.name)}
                  />
                </div>
              ))}
              <Button icon={<PlusOutlined />} onClick={() => add({ quantity: 1 })}>
                Adicionar produto
              </Button>
            </>
          )}
        </Form.List>
      </Card>

      <Card className="cartao">
        <div className="formulario-rodape">
          <Statistic title="Valor da compra (produtos menos desconto)" value={formatBRL(amount)} />
          <div className="linha-acoes">
            <Link href="/purchases">
              <Button>Voltar</Button>
            </Link>
            <Button
              type="primary"
              htmlType="submit"
              className="botao-linha-inteira"
              loading={pending}
              disabled={amount < 0}
            >
              Registrar compra
            </Button>
          </div>
        </div>
      </Card>
    </Form>
  );
}
