import { FormLogin } from "@/components/login-form";
import { LoginCard } from "@/components/login-card";
import { entrar } from "./actions";

export const metadata = { title: "Entrar" };

export default function LoginPage() {
  return (
    <LoginCard titulo="Entrar" descricao="Use o e-mail e a senha da sua conta.">
      <FormLogin entrar={entrar} />
    </LoginCard>
  );
}
